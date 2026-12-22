<?php

return [
    'max_days' => max(1, min(7, (int) env('POC_MAX_MEAL_PLAN_DAYS', 7))),
    'max_meals_per_day' => max(1, min(6, (int) env('POC_MAX_MEALS_PER_DAY', 6))),
    'max_ingredients_per_meal' => max(1, min(20, (int) env('POC_MAX_INGREDIENTS_PER_MEAL', 20))),
];
