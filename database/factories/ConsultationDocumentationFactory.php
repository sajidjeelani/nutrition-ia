<?php

namespace Database\Factories;

use App\Models\Consultation;
use App\Models\ConsultationDocumentation;
use App\Services\Clinical\ConsultationStore;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultationDocumentationFactory extends Factory
{
    protected $model = ConsultationDocumentation::class;

    public function definition(): array
    {
        return ['consultation_id' => Consultation::factory(), 'content' => ConsultationStore::blank(), 'review' => ['format' => 'general', 'sections' => array_fill_keys(ConsultationStore::reviewKeys('general'), ['reviewed' => true, 'needs_clarification' => false])], 'status' => 'draft'];
    }
}
