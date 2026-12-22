<?php
namespace Tests\Feature;
use App\Services\Consultations\PreVisitBriefService;
use App\Services\AI\ConsultationDocumentationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class PreVisitBriefTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();Http::preventStrayRequests();config(['voice-poc.api_key'=>'test-key','cache.default'=>'array']);
    }
    private function draft(array $values=[],array $quotes=[]): array
    {
        return array_replace(array_fill_keys(ConsultationDocumentationService::SECTIONS,null),$values)+[
            'soap'=>array_fill_keys(ConsultationDocumentationService::FORMATS['soap'],null),
            'adime'=>array_fill_keys(ConsultationDocumentationService::FORMATS['adime'],null),'pes_statement'=>null,
            'diagnosis_evidence'=>['practitioner_quote'=>null,'supporting_quote'=>null,'explicit_practitioner_attribution'=>false],
            'current_evidence'=>array_replace(array_fill_keys(array_keys(ConsultationDocumentationService::currentFields()),[]),$quotes),
        ];
    }
    private function providerResponse(array $draft): array
    {
        return ['status'=>'completed','output'=>[
            ['type'=>'message','content'=>[
                ['type'=>'output_text','text'=>json_encode($draft)]
            ]]
        ]];
    }
    private function fake(array $draft): void
    {
        Http::fake(['api.openai.com/*'=>Http::response($this->providerResponse($draft))]);
    }
    private function send(array $keys,array $extra=[])
    {
        return $this->postJson('/en/previews/nutritionist/consultations/lea-martin-1/document',array_replace([
            'consent'=>1,'fictional_consent'=>1,'include_context'=>1,'history_selection'=>1,'history_sections'=>$keys,
            'transcript'=>'My weight today is 66 kilograms.','context'=>'Fictional follow-up.',
        ],$extra));
    }
    public function test_normalized_history_uses_explicit_sources_counts_dates_and_original_comments(): void
    {
        DB::shouldReceive('connection')->never();$brief=app(PreVisitBriefService::class)->forPatient('lea-martin','en');
        $this->assertSame('2026-10-28',$brief['previous_visit']);$this->assertSame(64 .' kg',$brief['sections']['measurements'][0]['value']);
        $this->assertSame(65 .' kg',$brief['sections']['measurements'][1]['value']);
        $this->assertSame(['recorded'=>3,'completed'=>2,'partial'=>1,'skipped'=>0,'open_goals'=>2],$brief['counts']);
        $this->assertSame('Breakfast was easy but lunch was difficult at work.',$brief['sections']['comments'][0]['value']);
        $this->assertSame('Working on it',$brief['sections']['open_goals'][1]['status']);
        foreach ($brief['sections'] as $entries) foreach ($entries as $entry){$this->assertNotEmpty($entry['source_type']);$this->assertNotEmpty($entry['source_id']);}
        $this->assertSame('Review the food diary.',$brief['sections']['follow_up'][0]['value']);
        $this->assertSame(1,$brief['previous_plan']['meal_days'][0]['day']);
        $this->assertArrayNotHasKey('email',$brief);Http::assertNothingSent();
    }
    public function test_preparation_and_profile_routes_are_localized_and_read_only(): void
    {
        foreach (['fr','en'] as $locale) {
            $this->get('/'.$locale.'/previews/nutritionist/consultations/create?patient=lea-martin')->assertOk()
                ->assertSee(__('previsit.title',[],$locale))->assertSee('data-previsit-key="measurements" checked',false)
                ->assertSee(__('previsit.fixture_notice',[],$locale))->assertSee('value="lea-martin" selected',false)
                ->assertSee(__('previsit.start',[],$locale));
            $this->get('/'.$locale.'/previews/nutritionist/patients/lea-martin')->assertOk()->assertSee(__('previsit.prepare_next',[],$locale));
        }
        $this->get('/en/previews/nutritionist/consultations/create?patient=unknown')->assertNotFound();Http::assertNothingSent();
    }
    public function test_current_weight_is_bound_to_current_quote_and_previous_weight_is_retained_separately(): void
    {
        $this->fake($this->draft(['anthropometrics'=>'Historical weight 64 kg erroneously asserted as current.'],['anthropometrics'=>['My weight today is 66 kilograms.']]));
        $result=$this->send(['measurements'])->assertOk()->assertJsonPath('transcript','My weight today is 66 kilograms.')
            ->assertJsonPath('draft.anthropometrics','My weight today is 66 kilograms.')
            ->assertJsonPath('draft.historical_context.measurements.0.value','64 kg');
        $this->assertStringNotContainsString('64',$result->json('draft.anthropometrics'));Http::assertSentCount(1);
        Http::assertSent(function($request){$input=json_decode($request['input'][0]['content'][0]['text'],true);return $input['transcript']==='My weight today is 66 kilograms.' && $input['historical_context']['measurements'][0]['value']==='64 kg' && str_contains($request['instructions'],'HISTORICAL CONTEXT') && str_contains($request['instructions'],'CURRENT CONSULTATION TRANSCRIPT');});
    }
    public function test_unconfirmed_goals_and_historical_comments_cannot_become_current_statements(): void
    {
        $this->fake($this->draft(['nutrition_goals'=>'Patient achieved protein goal.','topics_discussed'=>'Goal reviewed.','patient_reported_concerns'=>'Lunch is difficult at work.'],[
            'nutrition_goals'=>['Include a protein source at breakfast.'],'topics_discussed'=>['Goal reviewed.'],'patient_reported_concerns'=>['Breakfast was easy but lunch was difficult at work.'],
        ]));
        $this->send(['open_goals','comments'])->assertOk()->assertJsonPath('draft.nutrition_goals',null)->assertJsonPath('draft.topics_discussed',null)
            ->assertJsonPath('draft.patient_reported_concerns',null)->assertJsonPath('draft.historical_context.comments.0.value','Breakfast was easy but lunch was difficult at work.');
        Http::assertSentCount(1);
    }
    public function test_transcription_output_remains_unmodified_when_history_is_selected(): void
    {
        config(['voice-poc.primary_provider'=>'openrouter','voice-poc.primary_model'=>'configured-test','voice-poc.openrouter.api_key'=>'test-router']);
        $transcript='My weight today is 66 kilograms.';
        $draft=$this->draft(['anthropometrics'=>'66 kg'],['anthropometrics'=>[$transcript]]);
        Http::fake(['openrouter.ai/*'=>Http::response(['text'=>$transcript]),'api.openai.com/*'=>Http::response($this->providerResponse($draft))]);
        $audio=\Illuminate\Http\UploadedFile::fake()->createWithContent('fictional.wav','RIFF'.pack('V',1636).'WAVEfmt '.pack('VvvVVvv',16,1,1,8000,16000,2,16).'data'.pack('V',1600).str_repeat("\0",1600));
        $path=$audio->getRealPath();
        $this->post('/en/previews/nutritionist/consultations/lea-martin-1/analyze',['audio'=>$audio,'consent'=>'1','fictional_consent'=>'1','include_context'=>'0','history_selection'=>'1','history_sections'=>['measurements','comments']],['Accept'=>'application/json'])
            ->assertOk()->assertJsonPath('transcript',$transcript)->assertJsonPath('draft.anthropometrics',$transcript)->assertJsonPath('draft.historical_context.measurements.0.value','64 kg');
        $this->assertFileDoesNotExist($path);Http::assertSentCount(2);
    }

    public function test_each_excluded_section_is_absent_at_the_server_provider_boundary(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (PreVisitBriefService::SECTIONS as $excluded) {
            Http::swap(new \Illuminate\Http\Client\Factory);Http::preventStrayRequests();$this->fake($this->draft());
            $keys=array_values(array_diff(PreVisitBriefService::SECTIONS,[$excluded]));$this->send($keys)->assertOk()->assertJsonMissingPath('draft.historical_context.'.$excluded);
            Http::assertSent(function($request)use($excluded,$keys){$input=json_decode($request['input'][0]['content'][0]['text'],true);$actual=array_keys($input['historical_context']);sort($actual);sort($keys);return !array_key_exists($excluded,$input['historical_context']) && $actual===$keys && array_keys($input['fictional_patient_context'])===['name'];});Http::assertSentCount(1);
        }
    }
    public function test_none_selected_supplies_no_history_and_tampered_history_is_rejected_without_request(): void
    {
        $draft=$this->draft();unset($draft['current_evidence']);$this->fake($draft);
        $this->send([])->assertOk();Http::assertSent(fn($request)=>json_decode($request['input'][0]['content'][0]['text'],true)['historical_context']===[]);Http::assertSentCount(1);
        Http::swap(new \Illuminate\Http\Client\Factory);Http::preventStrayRequests();
        foreach ([['history_sections'=>['unknown']],['historical_context'=>['measurements'=>'invented']],['history_sections'=>['measurements','measurements']]] as $extra) $this->send([],$extra)->assertStatus(422);
        Http::assertNothingSent();
    }
}
