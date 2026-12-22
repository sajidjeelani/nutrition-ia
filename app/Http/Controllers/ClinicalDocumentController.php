<?php
namespace App\Http\Controllers;

use App\Services\AI\{AiPipelineException, ClinicalDocumentService, ConsultationDocumentationService, NutritionPlanService};
use App\Services\Consultations\PreVisitBriefService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Log, Validator};
use Illuminate\Validation\Rule;
use Throwable;

final class ClinicalDocumentController extends Controller
{
    public function generate(Request $request,string $locale,string $fixture,ClinicalDocumentService $service,PreVisitBriefService $history)
    {
        $record=collect(config('consultation-preview.records'))->firstWhere('id',$fixture);abort_unless($record,404);
        $types=array_keys(config('document-templates'));
        $allowedFields=array_unique([...ConsultationDocumentationService::SECTIONS,...array_merge(...array_values(ConsultationDocumentationService::FORMATS)),'summary','practitioner_notes']);
        $rules=[
            'fictional_consent'=>['accepted'],'reviewed'=>['accepted'], 'document_type'=>['required',Rule::in($types)],
            'template_id'=>['required',Rule::in([...$types,'custom'])], 'patient_copy'=>['required','boolean'],
            'reviewed_consultation'=>['required','array:format,fields'], 'reviewed_consultation.format'=>['required','in:general,soap,adime'],
            'reviewed_consultation.fields'=>['required','array:'.implode(',',$allowedFields),'min:1','max:32'],
            'reviewed_consultation.fields.*'=>['nullable','string','max:6000'],
            'reviewed_plan'=>['nullable','array:'.implode(',',NutritionPlanService::FIELDS).',meal_strategy'],
            'reviewed_plan.*'=>['nullable','string','max:6000'], 'plan_reviewed'=>['required','boolean'],
            'transcript'=>['nullable','string','max:50000'], 'include_patient'=>['required','boolean'],
            'history_sections'=>['present','array','list','max:7'], 'history_sections.*'=>['string','distinct',Rule::in(PreVisitBriefService::SECTIONS)],
            'selected_history'=>['prohibited'], 'patient_context'=>['prohibited'],
            'recipient_context'=>['present','array:name,role,practice,address,email'],
            'recipient_context.*'=>['nullable','string','max:500'], 'recipient_context.email'=>['nullable','email','max:180'],
            'practitioner_instructions'=>['nullable','string','max:2000'],
            'custom_template'=>['nullable','array:name,headings,instructions'], 'custom_template.name'=>['required_if:template_id,custom','string','max:120'],
            'custom_template.headings'=>['required_if:template_id,custom','array','list','min:1','max:8'],
            'custom_template.headings.*'=>['required','string','max:100'],
            'custom_template.instructions'=>['nullable','string','max:1000'],
            'redraft'=>['nullable','array:key,content,instruction,source_refs'], 'redraft.key'=>['required_with:redraft','string','max:100'],
            'redraft.source_refs'=>['present_with:redraft','array','list','max:12'], 'redraft.source_refs.*'=>['string','max:180'],
            'redraft.content'=>['required_with:redraft','string','max:4000'], 'redraft.instruction'=>['required_with:redraft','string','max:1000'],
        ];
        $validator=Validator::make($request->all(),$rules);
        $headers=['Cache-Control'=>'no-store, private','X-Content-Type-Options'=>'nosniff'];
        if ($validator->fails()||strlen($request->getContent())>200000) return response()->json(['message'=>__('clinical_documents.validation')],422,$headers);
        $input=$validator->validated();
        $template=config('document-templates.'.$input['template_id']);
        if ($input['template_id']==='custom') {
            $headings=$input['custom_template']['headings'];$keys=array_map(fn($i)=>'custom_'.($i+1),array_keys($headings));
            $template=['name'=>$input['custom_template']['name'],'document_type'=>$input['document_type'],'sections'=>$keys,'headings'=>array_combine($keys,$headings),'required_sections'=>[$keys[0]],'patient_visible'=>in_array($input['document_type'],['nutrition_care_plan','consultation_summary'],true),'recipient_type'=>'external'];
            $input['practitioner_instructions']=implode("\n",array_filter([$input['practitioner_instructions']??'',$input['custom_template']['instructions']??'']));
        } else {
            if ($template['document_type']!==$input['document_type']) return response()->json(['message'=>__('clinical_documents.validation')],422,$headers);
            $template['name']=__($template['localized_name']);
            $template['headings']=array_combine($template['sections'],array_map(fn($key)=>__('clinical_documents.headings.'.$key),$template['sections']));
        }
        if (($input['patient_copy']&&!$template['patient_visible'])||(!empty($input['reviewed_plan'])&&!$input['plan_reviewed'])||isset($input['redraft'])&&!in_array($input['redraft']['key'],$template['sections'],true)||($input['patient_copy']&&($input['redraft']['key']??'')==='practitioner_notes')) return response()->json(['message'=>__('clinical_documents.validation')],422,$headers);
        if (!array_filter($input['reviewed_consultation']['fields'],fn($v)=>is_string($v)&&trim($v)!=='')) return response()->json(['message'=>__('clinical_documents.validation')],422,$headers);
        $patient=collect(config('patient-preview.patients'))->firstWhere('id',$record['patient_id']);
        // Identity is read from the existing fixture; contact, allergies and old weights are never automatically copied.
        $input['patient_context']=$input['include_patient']?['name'=>$patient['first_name'].' '.$patient['last_name'],'birth_date'=>$patient['birth_date']]:[];
        $input['selected_history']=$history->selected($record['patient_id'],$locale,$input['history_sections']);
        $input['patient_copy']=(bool)$input['patient_copy'];
        if ($input['patient_copy']) {
            unset($input['reviewed_consultation']['fields']['practitioner_notes'],$input['reviewed_consultation']['fields']['uncertain_or_missing_information'],$input['reviewed_plan']['practitioner_notes'],$input['reviewed_plan']['uncertain_or_missing_information']);
            // Raw supporting speech may contain private notes; patient copies use reviewed sources only.
            $input['transcript']='';
        }
        try {
            @set_time_limit(config('voice-poc.timeout')+15);
            return response()->json($service->generate($input,$template,$locale,$input['redraft']??null),200,$headers);
        } catch (Throwable $error) {
            Log::warning('Clinical document request stopped',['reason'=>$error instanceof AiPipelineException?$error->reason:'unexpected']);
            return response()->json(['message'=>__('clinical_documents.error')],503,$headers);
        }
    }
}
