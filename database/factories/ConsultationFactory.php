<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\Patient;
use App\Models\Practice;
use App\Models\Practitioner;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultationFactory extends Factory
{
    protected $model = Consultation::class;

    public function definition(): array
    {
        $practice = Practice::factory()->create();

        return ['practice_id' => $practice->id, 'patient_id' => Patient::factory()->create(['practice_id' => $practice->id])->id, 'practitioner_id' => Practitioner::factory()->create(['practice_id' => $practice->id])->id, 'status' => 'draft', 'consultation_language' => 'fr'];
    }
}
