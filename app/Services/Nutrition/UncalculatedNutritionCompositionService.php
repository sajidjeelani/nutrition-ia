<?php

namespace App\Services\Nutrition;

final class UncalculatedNutritionCompositionService implements NutritionCompositionServiceInterface
{
    public function forIngredients(array $ingredients): array
    {
        return array_fill_keys(['calories_kcal', 'protein_g', 'carbohydrate_g', 'fat_g', 'fibre_g', 'source'], null);
    }
}
