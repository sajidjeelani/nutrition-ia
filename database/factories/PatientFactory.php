<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\Practice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return ['practice_id' => Practice::factory(), 'first_name' => fake()->firstName(), 'last_name' => fake()->lastName(), 'preferred_language' => 'fr', 'status' => 'active'];
    }
}
