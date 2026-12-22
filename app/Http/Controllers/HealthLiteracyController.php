<?php
namespace App\Http\Controllers;
use App\Services\AI\{AiPipelineException,HealthLiteracyService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Log,Validator};
use Throwable;

final class HealthLiteracyController extends Controller
{
    public function generate(Request $request,string $locale,HealthLiteracyService $service) {
        $target=$request->has('target');
        $validator=Validator::make($request->all(),[
            'patient_facing_reviewed'=>['accepted'],'fictional_consent'=>['accepted'],
            'source_type'=>['required','in:nutrition_plan,patient_document,education'],
            'document_type'=>['required_if:source_type,patient_document','nullable','in:consultation_summary,nutrition_care_plan'],
            'preferred_language'=>['required','in:fr,en'],
            'sections'=>[$target?'prohibited':'required','array','min:1','max:700'],
            'sections.*'=>['required','string','max:'.config('health-literacy.max_section_length')],
            'target'=>['sometimes','array:source_section,source_text_hash,start_offset,end_offset,term,context,context_start,current_explanation'],
            'target.source_section'=>['required_with:target','string','max:120'],
            'target.source_text_hash'=>['required_with:target','regex:/^[a-f0-9]{8}$/'],
            'target.start_offset'=>['required_with:target','integer','min:0','max:6000'],
            'target.end_offset'=>['required_with:target','integer','min:1','max:6000'],
            'target.term'=>['required_with:target','string','max:'.config('health-literacy.max_term_length')],
            'target.context'=>['required_with:target','string','max:700'],
            'target.context_start'=>['required_with:target','integer','min:0','max:6000'],
            'target.current_explanation'=>['nullable','string','max:'.config('health-literacy.max_explanation_length')],
        ]);
        $headers=['Cache-Control'=>'no-store, private','X-Content-Type-Options'=>'nosniff'];
        if ($validator->fails()||strlen($request->getContent())>260000) return response()->json(['message'=>__('health_literacy.validation')],422,$headers);
        $input=$validator->validated();
        $keys=$target?[$input['target']['source_section']]:array_keys($input['sections']);
        $allowed=$input['source_type']==='patient_document'?'/^document\.(summary|findings|goals|considerations|agreed_plan|meal_strategy|monitoring|follow_up|guidance|custom_[1-8])$/':'/^(plan_summary|primary_goals|dietary_preferences|allergies_and_intolerances|foods_to_prioritize|foods_or_patterns_to_limit|hydration_guidance|meal_structure|daily_notes|monitoring_items|follow_up|shared_note|education_text|meal\.[0-6]\.[0-5]\.(description|portion_guidance|notes|preparation_[0-9]+))$/';
        foreach ($keys as $key) if (!is_string($key)||!preg_match($allowed,$key)) return response()->json(['message'=>__('health_literacy.validation')],422,$headers);
        if ($target) {$t=$input['target'];if (!HealthLiteracyService::validRange($t['context'],$t['term'],$t['start_offset']-$t['context_start'],$t['end_offset']-$t['context_start'])) return response()->json(['message'=>__('health_literacy.validation')],422,$headers);}
        elseif (array_sum(array_map(fn($value)=>mb_strlen($value,'UTF-8'),$input['sections']))>config('health-literacy.max_total_length')) return response()->json(['message'=>__('health_literacy.validation')],422,$headers);
        try { @set_time_limit(config('voice-poc.timeout')+15);return response()->json($service->generate($input),200,$headers); }
        catch (Throwable $error) { Log::warning('Patient explanation request stopped',['reason'=>$error instanceof AiPipelineException?$error->reason:'unexpected']);return response()->json(['message'=>__('health_literacy.error')],503,$headers); }
    }
}
