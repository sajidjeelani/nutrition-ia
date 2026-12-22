<?php

namespace Database\Factories;

use App\Models\Practice;
use App\Models\Practitioner;
use Illuminate\Database\Eloquent\Factories\Factory;

class PractitionerFactory extends Factory
{
    protected $model = Practitioner::class;

    public function definition(): array
    {
        return ['practice_id' => Practice::factory(), 'display_name' => fake()->name(), 'profession' => 'Dietitian', 'locale' => 'fr', 'status' => 'active'];
    }
}
