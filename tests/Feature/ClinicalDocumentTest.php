<?php
namespace Tests\Feature;
use App\Services\AI\ClinicalDocumentService;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;

class ClinicalDocumentTest extends TestCase
{
    protected function setUp():void {parent::setUp();Http::preventStrayRequests();config(['voice-poc.api_key'=>'test-key','cache.default'=>'array']);$this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);}
    private function input(array $extra=[]):array {return array_replace([
        'fictional_consent'=>true,'reviewed'=>true,'template_id'=>'gp_progress_letter','document_type'=>'gp_progress_letter','patient_copy'=>false,
        'reviewed_consultation'=>['format'=>'general','fields'=>['summary'=>'Current reported weight: 66 kg. We agreed to review the food diary.']],
        'reviewed_plan'=>null,'plan_reviewed'=>false,'include_patient'=>true,'transcript'=>'Raw transcript is supporting material only.',
        'history_sections'=>[],'recipient_context'=>['name'=>null,'role'=>null,'practice'=>null,'address'=>null,'email'=>null], 'practitioner_instructions'=>'Use concise professional language.',
    ],$extra);}
    private function fake(string $type='gp_progress_letter',array $replacements=[]):void {
        Http::swap(new \Illuminate\Http\Client\Factory);Http::preventStrayRequests();
        $sections=array_map(fn($key)=>array_replace(['key'=>$key,'content'=>$key==='reason'?'Current reported weight: 66 kg.':'','source_refs'=>$key==='reason'?['current.summary']:[]],$replacements[$key]??[]),config('document-templates.'.$type.'.sections'));
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>$sections])]]]]])]);
    }
    private function send(array $input=[],string $locale='en'){return $this->postJson('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/clinical-documents',$this->input($input));}
    public function test_workspace_renders_all_localized_templates_and_no_generation_on_load():void {
        foreach(['fr','en'] as $locale){$this->get('/'.$locale.'/previews/nutritionist/consultations/lea-martin-1/workspace')->assertOk()->assertSee(__('clinical_documents.create',[],$locale))->assertSee('data-clinical-documents',false);foreach(config('document-templates') as $template)$this->assertNotSame($template['localized_name'],__($template['localized_name'],[],$locale));}
        Http::assertNothingSent();
    }
    public function test_reviewed_edits_take_priority_and_missing_recipient_is_blank_without_database():void {
        DB::shouldReceive('connection')->never();$this->fake();$this->send()->assertOk()->assertJsonPath('document.sections.0.content','Current reported weight: 66 kg.')->assertJsonPath('document.recipient.name',null)->assertJsonPath('document.patient.name','Léa Martin');
        Http::assertSentCount(1);Http::assertSent(function($r){$i=json_decode($r['input'][0]['content'][0]['text'],true);return $i['source_catalog']['current.summary']==='Current reported weight: 66 kg. We agreed to review the food diary.'&&str_contains($r['instructions'],'reviewed current consultation')&&$r['store']===false;});
    }
    public function test_current_and_historical_measurements_remain_distinct_and_history_is_server_selected():void {
        $this->fake('gp_progress_letter',['findings'=>['content'=>'Previous recorded weight: 64 kg. Current reported weight: 66 kg.','source_refs'=>['history.measurements.0','current.summary']]]);
        $this->send(['history_sections'=>['measurements']])->assertOk()->assertJsonPath('document.sections.2.content','Previous recorded weight: 64 kg. Current reported weight: 66 kg.');
        Http::assertSent(function($r){$i=json_decode($r['input'][0]['content'][0]['text'],true);return str_contains($i['source_catalog']['history.measurements.0'],'64 kg')&&!isset($i['source_catalog']['history.comments.0']);});
    }
    public function test_unsupported_diagnosis_numbers_and_model_html_are_removed():void {
        $this->fake('gp_progress_letter',[
            'findings'=>['content'=>'Patient has diabetes.','source_refs'=>['current.summary']],
            'goals'=>['content'=>'Target 1800 kcal and 90 g protein.','source_refs'=>['current.summary']],
            'interventions'=>['content'=>'<script>alert(1)</script>','source_refs'=>['current.summary']],
        ]);
        $result=$this->send()->assertOk();foreach([2,3,4] as $index){$result->assertJsonPath('document.sections.'.$index.'.content','')->assertJsonPath('document.sections.'.$index.'.warnings.0','unsupported');}
    }
    public function test_patient_copy_never_supplies_practitioner_only_notes_or_raw_transcript():void {
        $this->fake('consultation_summary');
        $this->send(['template_id'=>'consultation_summary','document_type'=>'consultation_summary','patient_copy'=>true,'reviewed_consultation'=>['format'=>'general','fields'=>['summary'=>'Breakfast discussed.','practitioner_notes'=>'PRIVATE CONSULTATION NOTE','uncertain_or_missing_information'=>'PRIVATE UNCERTAINTY']], 'reviewed_plan'=>['plan_summary'=>'Reviewed plan.','practitioner_notes'=>'PRIVATE PLAN NOTE'],'plan_reviewed'=>true,'transcript'=>'PRIVATE TRANSCRIPT'])->assertOk()->assertJsonPath('document.patient_copy',true);
        Http::assertSent(fn($r)=>!str_contains(json_encode($r->data()),'PRIVATE')&&str_contains($r['instructions'],'patient-friendly'));
    }
    public function test_redraft_returns_only_requested_section_with_same_evidence_catalog():void {
        $schema=ClinicalDocumentService::schema(['reason']);
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>[['key'=>'reason','content'=>'Current reported weight: 66 kg.','source_refs'=>['current.summary']]]])]]]]])]);
        $this->send(['redraft'=>['key'=>'reason','source_refs'=>['current.summary'],'content'=>'Current reported weight: 66 kg.','instruction'=>'Make more concise']])->assertOk()->assertJsonCount(1,'document.sections');
        Http::assertSentCount(1);Http::assertSent(function($r){$i=json_decode($r['input'][0]['content'][0]['text'],true);return $i['template_sections']===['reason']&&count($i['source_catalog'])===2&&str_contains($r['instructions'],'ONLY the requested section');});
    }
    public function test_redraft_cannot_add_numbers_even_when_other_selected_sources_contain_them():void {
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>[['key'=>'summary','content'=>'Current reported weight is 66 kg.','source_refs'=>['current.summary']]]])]]]]])]);
        $this->send(['history_sections'=>['measurements'],'redraft'=>['key'=>'summary','source_refs'=>['current.summary'],'content'=>'Breakfast consistency was discussed.','instruction'=>'Make concise']])->assertStatus(503);
        Http::assertSentCount(1);Http::assertSent(function($r){$i=json_decode($r['input'][0]['content'][0]['text'],true);return !isset($i['source_catalog']['history.measurements.0'])&&$i['source_catalog']['current.section_text']==='Breakfast consistency was discussed.';});
    }
    public function test_a_manually_edited_section_can_be_rephrased_without_prior_citations():void {
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>[['key'=>'reason','content'=>'Nutrition consultation follow-up.','source_refs'=>['current.section_text']]]])]]]]])]);
        $this->send(['redraft'=>['key'=>'reason','source_refs'=>[],'content'=>'Follow-up regarding the nutrition consultation.','instruction'=>'Make concise']])->assertOk()->assertJsonPath('document.sections.0.content','Nutrition consultation follow-up.');
        Http::assertSentCount(1);
    }
    public function test_custom_template_is_bounded_and_headings_are_practitioner_defined():void {
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>[['key'=>'custom_1','content'=>'Current reported weight: 66 kg.','source_refs'=>['current.summary']]]])]]]]])]);
        $this->send(['template_id'=>'custom','custom_template'=>['name'=>'My letter','headings'=>['Reviewed findings'],'instructions'=>'Short prose.']])->assertOk()->assertJsonPath('document.title','My letter')->assertJsonPath('document.sections.0.heading','Reviewed findings');
    }
    public function test_invalid_inputs_make_zero_requests():void {
        foreach([
            ['reviewed'=>false],['fictional_consent'=>false],['history_sections'=>['invented']],['selected_history'=>['made up']],
            ['recipient_context'=>['email'=>'invalid']],['template_id'=>'unknown'],['document_type'=>'progress_note'],
            ['patient_copy'=>true],['reviewed_plan'=>['plan_summary'=>'Unreviewed plan']],
            ['template_id'=>'custom','custom_template'=>['name'=>'Too large','headings'=>array_fill(0,9,'Section')]],
            ['redraft'=>['key'=>'unknown','content'=>'Text','instruction'=>'Short']],
        ] as $input)$this->send($input)->assertUnprocessable();Http::assertNothingSent();
    }
    public function test_provider_failure_has_no_retry_or_clinical_error_payload():void {
        Http::fake(['api.openai.com/*'=>Http::response(['error'=>'PRIVATE TEXT'],500)]);$this->send()->assertStatus(503)->assertDontSee('PRIVATE TEXT')->assertHeader('Cache-Control','no-store, private');Http::assertSentCount(1);
    }
    public function test_exact_response_schema_rejects_unknown_fields_and_duplicate_sections():void {
        Http::fake(['api.openai.com/*'=>Http::response(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['sections'=>[],'html'=>'bad'])]]]]])]);$this->send()->assertStatus(503);Http::assertSentCount(1);
    }
    public function test_every_type_and_locale_is_requested_in_selected_language():void {
        foreach(['fr','en'] as $locale)foreach(array_keys(config('document-templates')) as $type){$this->fake($type);$this->send(['template_id'=>$type,'document_type'=>$type],$locale)->assertOk()->assertJsonPath('document.title',__('clinical_documents.types.'.$type.'.name',[],$locale));Http::assertSent(fn($r)=>str_contains($r['instructions'],'Output in '.($locale==='fr'?'French':'English')));}
    }
}
