<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\NutritionPlan;
use App\Services\Clinical\EngagementStore;
use App\Services\Clinical\HealthLiteracyStore;
use App\Services\Clinical\PatientMaterialSources;
use App\Services\Nutrition\PlanNutrition;
use App\Services\Portal\CurrentPatient;
use App\Support\PatientGoalText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PortalController extends Controller
{
    public function __construct(private CurrentPatient $context, private PatientMaterialSources $sources, private EngagementStore $engagement) {}

    private function plans()
    {
        $patient = $this->context->resolve();
        return $patient->nutritionPlans()->where('practice_id', $patient->practice_id)->where('status', 'approved')->orderByDesc('approved_at')->orderByDesc('id');
    }

    private function plan(string $id): NutritionPlan
    {
        return $this->plans()->where('public_id', $id)->firstOrFail();
    }

    public function home(Request $r)
    {
        app(\App\Services\Audit\AuditLogger::class)->record('patient.view', $this->context->resolve(), required:false);
        $plan = $this->plans()->first();
        return view('portal.home', ['plan' => $plan ? ['id' => $plan->public_id, 'title' => $plan->content['plan_title'] ?? __('portal.plan'), 'goals' => $plan->goals->pluck('content')->implode("\n")] : null,
            'recent' => $plan ? $plan->dailyCheckIns()->orderByDesc('check_in_date')->limit(3)->get(['check_in_date', 'status']) : collect(),
            'documents' => $this->documents()->get(['public_id', 'title', 'document_date'])]);
    }

    public function latest(string $locale)
    {
        $plan = $this->plans()->first();
        return $plan ? redirect()->route('patient.plans.show', ['locale' => $locale, 'plan' => $plan]) : view('portal.empty');
    }

    public function show(string $locale, string $plan)
    {
        $plan = $this->plan($plan);
        return view('portal.plan', ['material' => $this->sources->planProjection($plan), 'annotations' => app(HealthLiteracyStore::class)->patient($plan), 'sections' => $this->sources->sections($plan), 'materialLocale' => $plan->locale, 'planId' => $plan->public_id, 'composition' => app(PlanNutrition::class)->approved($plan, patient: true)]);
    }

    public function progress(Request $r, string $locale, ?string $plan = null)
    {
        $plan = $plan ? $this->plan($plan) : $this->plans()->first();
        if (! $plan) { return view('portal.empty'); }
        app(\App\Services\Audit\AuditLogger::class)->record('checkin.view', $plan, required:false);
        $input = $r->validate(['date' => ['sometimes', 'date_format:Y-m-d']]);
        $today = now($plan->patient->practice->timezone)->toDateString();
        $start = $plan->starts_on->format('Y-m-d');
        $lastDate = $plan->starts_on->copy()->addDays(max(0, $plan->days()->max('day_number') - 1))->min(now($plan->patient->practice->timezone))->format('Y-m-d');
        if ($start > $today) { return view('portal.empty'); }
        $date = $input['date'] ?? min($today, $lastDate);
        $day = $this->engagement->day($plan, $date);
        // Only allowlisted patient content and the identifiers needed to submit check-ins reach Blade.
        return view('portal.progress', ['planId' => $plan->public_id, 'date' => $date, 'start' => $start, 'lastDate' => $lastDate,
            'mealEntries' => $day->meals->map(fn ($m) => ['id' => $m->public_id, 'type' => $m->content['meal_type'] ?? null, 'title' => $m->content['title'] ?? '', 'checkin' => $plan->mealCheckIns()->where('nutrition_plan_meal_id', $m->id)->whereDate('check_in_date', $date)->first(['status', 'note'])]),
            'goalEntries' => $plan->goals->map(fn ($g) => ['id' => $g->public_id, 'title' => PatientGoalText::forPatient($g->content), 'checkin' => $plan->goalCheckIns()->where('nutrition_goal_id', $g->id)->whereDate('check_in_date', $date)->first(['status', 'note'])]),
            'daily' => $plan->dailyCheckIns()->whereDate('check_in_date', $date)->first(['status', 'note'])]);
    }

    public function save(Request $r, string $locale, string $plan)
    {
        $data = $r->validate([
            'date' => ['required', 'date_format:Y-m-d'], 'patient_id' => ['prohibited'], 'practice_id' => ['prohibited'],
            'meals' => ['sometimes', 'array', 'max:6'], 'meals.*' => ['array:id,status,note'], 'meals.*.id' => ['required', 'uuid', 'distinct'],
            'meals.*.status' => ['required', 'in:not_yet,completed,partial,skipped'], 'meals.*.note' => ['nullable', 'string', 'max:500'],
            'goals' => ['sometimes', 'array', 'max:20'], 'goals.*' => ['array:id,status,note'], 'goals.*.id' => ['required', 'uuid', 'distinct'],
            'goals.*.status' => ['required', 'in:unmarked,on_track,working,help'], 'goals.*.note' => ['nullable', 'string', 'max:500'],
            'daily' => ['sometimes', 'array:status,note'], 'daily.status' => ['required_with:daily', 'in:unmarked,great,okay,difficult'], 'daily.note' => ['nullable', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($plan, $data) {
            $this->context->resolve(true);
            $this->engagement->save($this->plan($plan), $data);
        });
        return redirect()->route('patient.checkins', ['locale' => $locale, 'plan' => $plan, 'date' => $data['date']])->with('portal_status', __('stored_plan.checkins_saved'));
    }

    private function documents()
    {
        $patient = $this->context->resolve();
        return $patient->clinicalDocuments()->where('practice_id', $patient->practice_id)->where('status', 'approved')->where('patient_copy', true)->whereIn('document_type', ['nutrition_care_plan', 'consultation_summary']);
    }

    public function document(string $locale, string $document)
    {
        $document = $this->documents()->where('public_id', $document)->firstOrFail();
        return view('portal.document', ['material' => $this->sources->documentProjection($document), 'annotations' => app(HealthLiteracyStore::class)->patient($document), 'sections' => $this->sources->sections($document), 'materialLocale' => $document->locale]);
    }
}
