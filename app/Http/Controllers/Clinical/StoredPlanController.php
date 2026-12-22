<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoredPlanRequest;
use App\Models\NutritionPlan;
use App\Services\AI\AiPipelineException;
use App\Services\AI\ConsultationDocumentationService;
use App\Services\AI\NutritionPlanService;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\NutritionPlanStore;
use App\Services\Nutrition\NutritionCatalog;
use App\Services\Nutrition\PlanNutrition;
use Illuminate\Http\Request;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Str;

final class StoredPlanController extends Controller
{
    public function __construct(private CurrentPractitioner $context, private NutritionPlanStore $store, private PlanNutrition $nutrition) {}

    public function index(string $locale, string $consultation)
    {
        $consultation = $this->context->consultation($consultation);

        return view('clinical.plans.index', ['consultation' => $consultation, 'plans' => $consultation->nutritionPlans()->where('practice_id', $this->context->resolve()->practice_id)->latest()->get()]);
    }

    public function create(string $locale, string $consultation)
    {
        $record = $this->context->consultation($consultation);
        abort_unless($record->saved_at && ! $record->patient->archived_at, 422, __('stored_plan.consultation_required'));

        return $this->editor($record, null);
    }

    public function show(string $locale, string $plan)
    {
        $record = $this->context->plan($plan);

        return $record->status === 'approved' ? view('clinical.plans.show', ['plan' => $record, 'snapshot' => $this->store->snapshot($record), 'composition' => $this->nutrition->approved($record)]) : $this->editor($record->consultation, $record);
    }

    private function editor($consultation, $plan, ?array $generated = null)
    {
        $patient = ['id' => $consultation->patient->public_id, 'first_name' => $consultation->patient->first_name, 'last_name' => $consultation->patient->last_name];
        $source = $generated ? null : $this->source($consultation);
        if (! $source && filled($consultation->transcript?->content)) {
            $source = ['source' => 'transcript', 'transcript_revision' => hash('sha256', $consultation->transcript->content)];
        }
        $initial = $plan ? $this->store->snapshot($plan) : ['public_id' => (string) Str::uuid(), 'version' => 0, 'status' => 'draft', 'locale' => $generated['locale'] ?? $consultation->consultation_language, 'patient_visible_notes' => false, 'goal_ids' => [], 'plan' => null, 'states' => []];

        $matches = $plan ? $this->nutrition->editorChoices($plan) : [];
        $composition = $plan ? $this->nutrition->draft($plan) : null;

        return view('clinical.plans.editor', compact('patient', 'consultation', 'plan', 'initial', 'source', 'matches', 'composition', 'generated'));
    }

    public function source($consultation): ?array
    {
        $doc = $consultation->documentation;
        $review = $doc?->review;
        if (! $doc || ! $consultation->transcript) {
            return null;
        }foreach ($review['sections'] ?? [] as $state) {
            if (! $state['reviewed'] || $state['needs_clarification']) {
                return null;
            }
        }$format = $review['format'] ?? null;
        if (! in_array($format, ['general', 'soap', 'adime'])) {
            return null;
        }$fields = $format === 'general' ? array_intersect_key($doc->content, array_flip(ConsultationDocumentationService::SECTIONS)) : $doc->content[$format];

        return ['reviewed_consultation' => ['format' => $format, 'fields' => $fields], 'reviewed' => true, 'consent' => true, 'fictional_consent' => true, 'transcript' => $consultation->transcript->content, 'context' => '', 'include_context' => false];
    }

    public function save(StoredPlanRequest $r, string $locale, string $consultation)
    {
        $input = $r->validated();
        [$consultation, $record] = $this->editable($consultation, $input);
        $record = $this->store->save($consultation, $input, $record);

        return response()->json(['snapshot' => $this->store->snapshot($record), 'url' => route('clinical.plans.show', ['locale' => $locale, 'plan' => $record]), 'message' => __('stored_plan.saved')]);
    }

    public function composition(StoredPlanRequest $r, string $locale, string $consultation)
    {
        $input = $r->validated();
        [, $record] = $this->editable($consultation, $input);
        $composition = $this->store->preview($input, $record);

        return response()->view('nutrition.plan-summary', compact('composition'))->header('Cache-Control', 'private, no-store');
    }

    public function search(Request $request, NutritionCatalog $catalog)
    {
        $this->context->resolve();
        $input = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $dataset = $catalog->active();
        $results = $dataset ? $catalog->search($dataset->id, $input['q'])->map(function ($food) use ($dataset) {
            $food->version = $dataset->version;

            return $this->nutrition->choice($food);
        }) : [];

        return response()->json(['results' => $results, 'available' => $dataset !== null])->header('Cache-Control', 'private, no-store');
    }

    private function editable(string $consultation, array $input): array
    {
        $consultation = $this->context->consultation($consultation);
        abort_if($consultation->patient->archived_at, 409);
        $record = NutritionPlan::where('public_id', $input['public_id'])->first();
        if ($record) {
            abort_unless($record->practice_id === $consultation->practice_id && $record->consultation_id === $consultation->id, 404);
            abort_unless($record->status === 'draft' && $record->version === (int) $input['version'], 409, __('stored_plan.conflict'));
        } else {
            abort_unless((int) $input['version'] === 0, 409);
        }

        return [$consultation, $record];
    }

    public function approve(Request $r, string $locale, string $plan)
    {
        $data = $r->validate(['confirmed' => ['accepted'], 'version' => ['required', 'integer', 'min:1']]);
        $plan = $this->context->plan($plan);
        abort_if($plan->patient->archived_at, 409);
        $this->store->approve($plan, $data['version']);

        $url = route('clinical.plans.show', ['locale' => $locale, 'plan' => $plan]);
        if ($r->expectsJson()) {
            return response()->json(['url' => $url, 'message' => __('stored_plan.approved')]);
        }

        return redirect($url)->with('clinical_status', __('stored_plan.approved'));
    }

    public function generate(Request $r, string $locale, string $consultation, NutritionPlanService $service)
    {
        $consultation = $this->context->consultation($consultation);
        abort_if($consultation->patient->archived_at, 409);
        abort_if(strlen($r->getContent()) > 1000000, 413);
        $launch = $r->routeIs('clinical.plans.transcript.generate');
        $fromTranscript = $launch || $r->input('source') === 'transcript';
        $source = $fromTranscript && filled($consultation->transcript?->content)
            ? ['reviewed_consultation' => ['format' => 'transcript', 'fields' => []], 'transcript' => $consultation->transcript->content]
            : ($fromTranscript ? null : $this->source($consultation));
        abort_unless($source, 422, __('stored_plan.consultation_required'));
        if ($fromTranscript) {
            $revision = $r->validate(['transcript_revision' => ['required', 'string', 'size:64']])['transcript_revision'];
            if (! hash_equals(hash('sha256', $source['transcript']), $revision)) {
                if ($launch) {
                    return back()->with('scribe_plan_error', __('stored_scribe.source_changed'));
                }
                abort(409, __('stored_scribe.source_changed'));
            }
        }
        $input = $launch
            ? ['plan_locale' => $consultation->patient->preferred_language ?: $consultation->consultation_language, 'days' => 7, 'detail' => 'simple']
            : $r->validate(['plan_locale'=>['required','in:fr,en'],'days' => ['required', 'integer', 'in:1,3,7', 'max:'.config('nutrition-plan.max_days')], 'detail' => ['required', 'in:simple,detailed'], 'instructions' => ['nullable', 'string', 'max:3000'], 'current_meal' => ['sometimes', 'array'], 'plan_constraints' => ['sometimes', 'array']]
                + ($fromTranscript ? [] : ['consent' => ['accepted'], 'fictional_consent' => ['accepted']]));
        $single = $r->routeIs('clinical.plans.meal');
        try {
            if ($single) {
                if (! isset($input['current_meal'],$input['plan_constraints'])) {
                    return response()->json(['message' => __('stored_plan.invalid')], 422);
                }NutritionPlanService::validateValue($input['current_meal'], NutritionPlanService::mealSchema());
                foreach (NutritionPlanService::FIELDS as $key) {
                    if (! array_key_exists($key, $input['plan_constraints']) || ($input['plan_constraints'][$key] !== null && (! is_string($input['plan_constraints'][$key]) || mb_strlen($input['plan_constraints'][$key]) > 2500))) {
                        return response()->json(['message' => __('stored_plan.invalid')], 422);
                    }
                }
            }

            $generated = $service->generate($input + $source, [], $input['plan_locale'], $single ? $input['current_meal'] : null, $single ? $input['plan_constraints'] : []);
            if ($launch) {
                $response = $this->editor($consultation, null, $generated + ['locale' => $input['plan_locale'], 'days' => $input['days']]);

                return response($response)->header('Cache-Control', 'private, no-store');
            }

            return response()->json($generated)->header('Cache-Control', 'private, no-store');
        } catch (\Throwable $e) {
            Log::warning('Stored plan generation stopped', ['reason' => $e instanceof AiPipelineException ? $e->reason : 'unexpected']);

            if ($launch) {
                return back()->with('scribe_plan_error', __('nutrition_plan.errors.generation'));
            }

            return response()->json(['message' => __('nutrition_plan.errors.generation'), 'generation_state' => 'error'],503);
        }
    }
}
