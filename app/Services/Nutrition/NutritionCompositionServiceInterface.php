<?php

namespace App\Services\Nutrition;

interface NutritionCompositionServiceInterface
{
    /** Deterministic composition only; unknown values must remain null. */
    public function forIngredients(array $ingredients): array;
}
