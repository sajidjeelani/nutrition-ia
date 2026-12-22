<?php
namespace Tests\Feature;
use App\Services\AI\HealthLiteracyService;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;

class HealthLiteracyTest extends TestCase
{
    protected function setUp():void {parent::setUp();Http::preventStrayRequests();config(['voice-poc.api_key'=>'test-key','cache.default'=>'array']);$this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);}
    private function source():string{return 'Your plan includes soluble fibre and soluble fibre.';}
    private function annotation(array $extra=[]):array{return array_replace(['term'=>'soluble fibre','exact_source_text'=>'soluble fibre','source_section'=>'plan_summary','occurrence_index'=>0,'explanation'=>'A type of fibre that dissolves in water.'],$extra);}
    private function fake(array $annotations):void{Http::swap(new \Illuminate\Http\Client\Factory);Http::preventStrayRequests();Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['annotations'=>$annotations])]]]]])]);}
    private function input(array $extra=[]):array{return array_replace(['source_type'=>'nutrition_plan','preferred_language'=>'en','patient_facing_reviewed'=>true,'fictional_consent'=>true,'sections'=>['plan_summary'=>$this->source()]],$extra);}
    private function send(array $extra=[],string $locale='en'){return $this->postJson('/'.$locale.'/previews/patient-language/generate',$this->input($extra));}
    public function test_exact_annotations_only_leave_source_unchanged_and_have_traceable_occurrences_without_database():void{
        DB::shouldReceive('connection')->never();$this->fake([$this->annotation(),$this->annotation(['occurrence_index'=>1])]);$source=$this->source();
        $r=$this->send()->assertOk()->assertJsonCount(2,'annotations')->assertJsonPath('annotations.0.start_offset',19)->assertJsonPath('annotations.1.start_offset',37)->assertJsonPath('annotations.0.review_status','not_reviewed')->assertJsonPath('annotations.0.locale','en');
        $this->assertSame($source,$this->source());$this->assertArrayNotHasKey('replacement_text',$r->json());$this->assertArrayNotHasKey('sections',$r->json());$this->assertSame(HealthLiteracyService::signature($source),$r->json('annotations.0.source_text_hash'));Http::assertSentCount(1);
    }
    public function test_spelling_case_missing_sections_duplicate_and_overlap_are_rejected():void{
        foreach([
            [$this->annotation(['term'=>'soluble fiber','exact_source_text'=>'soluble fiber'])],
            [$this->annotation(['exact_source_text'=>'soluble fiber'])],
            [$this->annotation(['source_section'=>'missing'])],
            [$this->annotation(['occurrence_index'=>99])],
            [$this->annotation(),$this->annotation()],
            [$this->annotation(),$this->annotation(['term'=>'fibre','exact_source_text'=>'fibre'])],
        ] as $items){$this->fake($items);$this->send()->assertStatus(503);Http::assertSentCount(1);}
    }
    public function test_unicode_codepoint_ranges_and_fr_output_do_not_translate_source():void{
        $source='Élodie 🍐 : fibres solubles.';$this->fake([$this->annotation(['term'=>'fibres solubles','exact_source_text'=>'fibres solubles','explanation'=>'Un type de fibres qui se dissout dans l’eau.'])]);
        $this->send(['sections'=>['plan_summary'=>$source],'preferred_language'=>'fr'],'fr')->assertOk()->assertJsonPath('annotations.0.start_offset',11)->assertJsonPath('annotations.0.end_offset',26)->assertJsonPath('annotations.0.locale','fr');
        Http::assertSent(function($r)use($source){$i=json_decode($r['input'][0]['content'][0]['text'],true);return $i['patient_facing_sections']['plan_summary']===$source&&str_contains($r['instructions'],'French');});
        $this->assertFalse(HealthLiteracyService::validRange($source,'fibres solubles',10,25));
    }
    public function test_explanation_bounds_advice_personal_claims_numbers_and_html_are_rejected():void{
        foreach(['',str_repeat('a',401),'You should avoid all carbohydrates.','Because you have diabetes, avoid sugar.','Take 500 mg daily.','<img src=x onerror=alert(1)>'] as $text){$this->fake([$this->annotation(['explanation'=>$text])]);$this->send()->assertStatus(503);}
    }
    public function test_exact_shape_and_annotation_limit_are_enforced():void{
        foreach([[$this->annotation(['unexpected'=>'replacement'])],array_fill(0,21,$this->annotation())] as $items){$this->fake($items);$this->send()->assertStatus(503);}
    }
    public function test_regeneration_sends_only_target_and_local_context_not_other_sections():void{
        $context='Your plan includes soluble fibre.';$term='soluble fibre';$this->fake([$this->annotation()]);$input=$this->input();unset($input['sections']);$input['target']=['source_section'=>'plan_summary','source_text_hash'=>HealthLiteracyService::signature($context),'start_offset'=>19,'end_offset'=>32,'term'=>$term,'context'=>$context,'context_start'=>0,'current_explanation'=>'Previous definition.'];
        $this->postJson('/en/previews/patient-language/generate',$input)->assertOk()->assertJsonCount(1,'annotations')->assertJsonPath('annotations.0.term',$term);
        Http::assertSentCount(1);Http::assertSent(function($r)use($context){$i=json_decode($r['input'][0]['content'][0]['text'],true);return $i['patient_facing_sections']===['plan_summary'=>$context]&&$i['target']['current_explanation']==='Previous definition.';});
    }
    public function test_invalid_target_offsets_do_not_call_provider():void{
        $input=$this->input();unset($input['sections']);$input['target']=['source_section'=>'plan_summary','source_text_hash'=>'12345678','start_offset'=>0,'end_offset'=>13,'term'=>'soluble fibre','context'=>$this->source(),'context_start'=>0];$this->postJson('/en/previews/patient-language/generate',$input)->assertUnprocessable();Http::assertNothingSent();
    }
    public function test_private_sections_internal_documents_and_unreviewed_content_are_blocked():void{
        foreach([['patient_facing_reviewed'=>false],['fictional_consent'=>false],['sections'=>['practitioner_notes'=>'PRIVATE']],['sections'=>['soap.assessment'=>'PRIVATE']],['preferred_language'=>'de'],['source_type'=>'patient_document','document_type'=>'gp_progress_letter','sections'=>['document.summary'=>'Text']],['source_type'=>'patient_document','document_type'=>'progress_note','sections'=>['document.summary'=>'Text']]] as $input)$this->send($input)->assertUnprocessable();Http::assertNothingSent();
    }
    public function test_both_patient_copy_document_types_are_supported():void{
        foreach(['consultation_summary','nutrition_care_plan'] as $type){$this->fake([$this->annotation(['source_section'=>'document.summary'])]);$this->send(['source_type'=>'patient_document','document_type'=>$type,'sections'=>['document.summary'=>$this->source()]])->assertOk();}
    }
    public function test_provider_failure_has_no_retry_and_no_source_or_technical_error_details():void{
        Http::fake(['api.openai.com/*'=>Http::response(['error'=>'SECRET PROVIDER MESSAGE'],500)]);$this->send()->assertStatus(503)->assertDontSee('SECRET PROVIDER MESSAGE')->assertDontSee($this->source())->assertHeader('Cache-Control','no-store, private');Http::assertSentCount(1);
    }
    public function test_preview_routes_and_translations_render_without_provider_calls():void{
        foreach(['fr','en'] as $locale){$this->get('/'.$locale.'/previews/patient/plan')->assertOk()->assertSee(__('health_literacy.title',[],$locale))->assertSee('data-health-literacy-editor',false);$this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()->assertSee(__('health_literacy.generate',[],$locale));}Http::assertNothingSent();
    }
}
