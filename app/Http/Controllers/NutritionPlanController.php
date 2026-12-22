<?php

namespace App\Http\Controllers;

use App\Services\AI\AiPipelineException;
use App\Services\AI\ConsultationDocumentationService;
use App\Services\AI\NutritionPlanService;
use Illuminate\Http\Request;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class NutritionPlanController extends Controller
{
    public function generate(Request $request, string $locale, string $fixture, NutritionPlanService $service)
    {
        $record = collect(config('consultation-preview.records'))->firstWhere('id', $fixture);
        abort_unless($record, 404);
        $format = $request->input('reviewed_consultation.format');
        if (! is_string($format)) $format = '';
        $fields = $format === 'general' ? ConsultationDocumentationService::SECTIONS : (ConsultationDocumentationService::FORMATS[$format] ?? []);
        $single = $request->routeIs('preview.consultations.nutrition-meal');
        $rules = [
            'consent' => ['accepted'], 'fictional_consent' => ['accepted'], 'reviewed' => ['accepted'],
            'reviewed_consultation' => ['required', 'array:format,fields'],
            'reviewed_consultation.format' => ['required', 'in:general,soap,adime'],
            'reviewed_consultation.fields' => ['required', 'array:'.implode(',', $fields)],
            'transcript' => ['required', 'string', 'max:50000'], 'context' => ['nullable', 'string', 'max:3000'],
            'instructions' => ['nullable', 'string', 'max:3000'], 'include_context' => ['required', 'boolean'],
            'days' => ['required', 'integer', 'in:1,3,7', 'max:'.config('nutrition-plan.max_days')],
            'detail' => ['required', 'in:simple,detailed'],
        ];
        foreach ($fields as $field) $rules['reviewed_consultation.fields.'.$field] = ['present', 'nullable', 'string', 'max:6000'];
        if ($single) {
            $rules['current_meal'] = ['required', 'array'];
            $rules['plan_constraints'] = ['required', 'array:'.implode(',', NutritionPlanService::FIELDS)];
            foreach (NutritionPlanService::FIELDS as $field) $rules['plan_constraints.'.$field] = ['present', 'nullable', 'string', 'max:2500'];
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails() || strlen($request->getContent()) > 160000) {
            return response()->json(['message' => __('nutrition_plan.errors.validation')], 422, ['Cache-Control' => 'no-store, private']);
        }
        $input = $validator->validated();
        try {
            if ($single) NutritionPlanService::validateValue($input['current_meal'], NutritionPlanService::mealSchema());
            $patient = collect(config('patient-preview.patients'))->firstWhere('id', $record['patient_id']);
            $context = $request->boolean('include_context') ? [
                'name' => $patient['first_name'].' '.$patient['last_name'], 'goals' => __('patients.mock.goals'),
                'allergies' => __('consultations.allergy_copy'), 'previous_plan_summary' => __('consultations.previous_copy'),
            ] : [];
            @set_time_limit(config('voice-poc.timeout') + 15);
            $result = $service->generate($input, $context, $locale, $input['current_meal'] ?? null, $input['plan_constraints'] ?? []);

            return response()->json($result, 200, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
        } catch (Throwable $error) {
            Log::warning('Nutrition plan generation stopped', ['reason' => $error instanceof AiPipelineException ? $error->reason : 'unexpected']);

            return response()->json(['message' => __('nutrition_plan.errors.generation'), 'generation_state' => 'error'], 503, ['Cache-Control' => 'no-store, private']);
        }
    }
}
