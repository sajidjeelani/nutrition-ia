<?php

namespace App\Services\Clinical;

use App\Models\ClinicalDocument;
use App\Models\Consultation;
use App\Models\NutritionPlan;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Services\Access\CurrentPractice;
use Illuminate\Support\Facades\Gate;

final class CurrentPractitioner
{
    public function resolve(): Practitioner
    {
        $membership = app(CurrentPractice::class)->resolve();
        Gate::authorize('clinical');

        return Practitioner::where('practice_id', $membership->practice_id)->where('user_id', $membership->user_id)->where('status', 'active')->firstOrFail();
    }

    public function plan(string $id): NutritionPlan
    {
        return NutritionPlan::where('practice_id', $this->resolve()->practice_id)->where('public_id', $id)->with(['patient', 'consultation', 'days.meals.ingredients', 'goals'])->firstOrFail();
    }

    public function document(string $id): ClinicalDocument
    {
        return ClinicalDocument::where('practice_id', $this->resolve()->practice_id)->where('practitioner_id', $this->resolve()->id)->where('public_id', $id)->with(['patient', 'consultation', 'practitioner', 'sections'])->firstOrFail();
    }

    public function patients()
    {
        return Patient::where('practice_id', $this->resolve()->practice_id);
    }

    public function consultations()
    {
        return Consultation::where('practice_id', $this->resolve()->practice_id);
    }

    public function patient(string $id): Patient
    {
        return $this->patients()->where('public_id', $id)->firstOrFail();
    }

    public function consultation(string $id): Consultation
    {
        return $this->consultations()->where('public_id', $id)->with(['patient', 'practitioner', 'transcript', 'documentation'])->firstOrFail();
    }
}
