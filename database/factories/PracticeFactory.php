<?php

namespace Database\Factories;

use App\Models\Practice;
use Illuminate\Database\Eloquent\Factories\Factory;

class PracticeFactory extends Factory
{
    protected $model = Practice::class;

    public function definition(): array
    {
        return ['name' => 'Fictional practice', 'slug' => fake()->unique()->slug(), 'default_locale' => 'fr', 'timezone' => 'Europe/Paris', 'status' => 'active'];
    }
}
