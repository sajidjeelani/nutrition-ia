<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\ConsultationTranscript;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultationTranscriptFactory extends Factory
{
    protected $model = ConsultationTranscript::class;

    public function definition(): array
    {
        return ['consultation_id' => Consultation::factory(), 'content' => 'Fictional transcript for testing.', 'language' => 'en'];
    }
}
