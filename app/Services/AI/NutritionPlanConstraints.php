<?php

namespace App\Services\AI;

use Illuminate\Support\Str;

/** Conservative literal screening, not an ingredient-safety or clinical guarantee. */
final class NutritionPlanConstraints
{
    private const ALLERGENS = [
        ['peanut', 'peanuts', 'arachide', 'arachides', 'cacahuete', 'cacahuetes'],
        ['milk', 'lait', 'dairy', 'laitier', 'laitiers', 'yogurt', 'yoghurt', 'yaourt', 'cheese', 'fromage', 'butter', 'beurre'],
        ['egg', 'eggs', 'oeuf', 'oeufs'], ['soy', 'soya', 'soja', 'tofu'],
        ['wheat', 'ble', 'gluten'], ['sesame'], ['almond', 'almonds', 'amande', 'amandes'],
        ['cashew', 'cashews', 'cajou'], ['fish', 'poisson', 'salmon', 'saumon', 'tuna', 'thon'],
        ['shellfish', 'shrimp', 'prawn', 'crevette', 'crustace', 'crustaces'],
    ];

    public static function normalized(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    public static function contains(string $text, string $term): bool
    {
        return (bool) preg_match('/(?<![a-z])'.preg_quote(self::normalized($term), '/').'(?![a-z])/u', self::normalized($text));
    }

    public static function extract(array $sources): array
    {
        $allergies = []; $preferences = []; $prohibited = []; $vegetarian = false;
        // Sources arrive in priority order. Reviewed fields replace stale transcript wording.
        foreach ($sources as $source => $text) {
            if ($source === 'transcript' && preg_match('/allerg|intoleran/i', $sources['reviewed'] ?? '')) continue;
            foreach (preg_split('/[\n.!?]+/u', $text) as $sentence) {
                $sentence = trim($sentence); $normal = self::normalized($sentence);
                if ($sentence === '') continue;
                $negativeAllergy = preg_match('/no (?:known |food )?allerg|not allergic|aucune allerg|pas (?:d.allerg|allergique)/', $normal);
                $allergy = ! $negativeAllergy && preg_match('/allerg|intoleran/', $normal);
                $avoid = preg_match('/\b(?:avoid|without|exclude|no|sans|eviter|exclure|interdit)\b/', $normal);
                if ($allergy) $allergies[] = $sentence;
                if ($allergy || $avoid) {
                    if (preg_match('/(?:allerg(?:ic|ique)\s+(?:to|a|au|aux)|allergies?\s*:|intoleran\w*\s+(?:to|a|au|aux)|\b(?:avoid|without|sans|eviter|exclure|no))\s+([a-z][a-z ,\/-]{1,80})/', $normal, $match)) {
                        foreach (preg_split('/\s+(?:and|et)\s+|[,\/]/', $match[1]) as $term) {
                            $term = preg_replace('/^(?:the|les|le|la|des|du)\s+/', '', trim($term));
                            if (str_word_count($term) <= 4 && strlen($term) > 1) $prohibited = array_merge($prohibited, [$term, $term.'s']);
                        }
                    }
                    foreach (self::ALLERGENS as $group) {
                        foreach ($group as $term) {
                            if (self::contains($normal, $term)) { $prohibited = array_merge($prohibited, $group); break; }
                        }
                    }
                }
                if (preg_match('/vegetarian|vegetarien|vegetarienne|vegan|vegetalien/', $normal)
                    && ! preg_match('/not (?:a )?vegetarian|pas vegetar/', $normal)) {
                    $vegetarian = true; $preferences[] = $sentence;
                } elseif (preg_match('/\bhalal\b|\bno pork\b|\bsans porc\b|\bdislikes?\b|\bprefers?\b|\bpreference|n.aime pas|aime manger/', $normal)) {
                    $preferences[] = $sentence;
                }
            }
        }

        return ['allergies' => array_values(array_unique($allergies)), 'preferences' => array_values(array_unique($preferences)), 'prohibited' => array_values(array_unique($prohibited)), 'vegetarian' => $vegetarian];
    }

    public static function flags(array $meal, array $constraints): array
    {
        $ingredients = implode(' ', array_column($meal['ingredients'], 'name'));
        $flags = [];
        foreach ($constraints['prohibited'] as $term) {
            if (self::contains($ingredients, $term)) { $flags[] = 'restriction'; break; }
        }
        if ($constraints['vegetarian']) {
            foreach (['meat', 'beef', 'chicken', 'pork', 'fish', 'salmon', 'tuna', 'shrimp', 'ham', 'bacon', 'viande', 'boeuf', 'poulet', 'porc', 'poisson', 'saumon', 'thon', 'crevette', 'jambon', 'gelatin', 'gelatine'] as $term) {
                if (self::contains($ingredients, $term)) { $flags[] = 'preference'; break; }
            }
        }

        return array_values(array_unique($flags));
    }
}
