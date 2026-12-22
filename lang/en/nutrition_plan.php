<?php



return [

    'title' => 'Nutrition Plan',

    'consultation' => 'Consultation',

    'create' => 'Create Nutrition Plan',

    'review_required' => 'Review every section of the selected consultation format before creating a plan.',

    'intro' => 'Prepare a draft from the reviewed consultation. Your edits take priority.',

    'days' => 'Plan duration',

    'day_option' => ':count day(s)',

    'detail' => 'Meal detail',

    'simple' => 'Simple',

    'detailed' => 'Detailed',

    'instructions' => 'Additional instructions',

    'instructions_hint' => 'For example: quick breakfasts suitable for work days.',

    'draft_notice' => 'Draft for practitioner review. Nothing is saved or sent to the patient.',

    'nutrition_pending' => 'Nutrition values not calculated yet.',

    'safety' => 'Check restrictions, ingredient labels and portions before approval. Text screening cannot guarantee ingredient safety.',

    'back' => 'Back to consultation',

    'regenerate' => 'Regenerate Plan',

    'generating' => 'Preparing your plan…',

    'regenerating_meal' => 'Preparing a new meal option…',

    'day' => 'Day :number',

    'add_meal' => 'Add Meal',

    'remove_meal' => 'Remove Meal',

    'duplicate_meal' => 'Duplicate Meal',

    'regenerate_meal' => 'Regenerate Meal',

    'meal_type' => 'Meal',

    'meal_title' => 'Meal title',

    'description' => 'Description',

    'ingredients' => 'Ingredients',

    'ingredient' => 'Ingredient',

    'amount' => 'Amount',

    'unit' => 'Unit',

    'unspecified' => 'Not specified',

    'add_ingredient' => 'Add ingredient',

    'remove_ingredient' => 'Remove ingredient',

    'portion_guidance' => 'Portion guidance',

    'preparation_steps' => 'Preparation steps',

    'steps_hint' => 'One step per line.',

    'notes' => 'Meal notes',

    'why' => 'Why this meal?',

    'reviewed' => 'Reviewed',

    'needs_changes' => 'Needs changes',

    'not_reviewed' => 'Not reviewed',

    'incomplete_meal' => 'Add meal details',
    'review_count' => ':done / :total meals reviewed',

    'approve' => 'Approve Plan',

    'approval' => 'This nutrition plan has not been saved or sent.',

    'empty' => 'No supported meals were drafted. Add a meal manually or clarify the reviewed goals.',

    'stale' => 'The consultation or generation instructions changed. Review the source and regenerate the plan before approval.',

    'limit' => 'The configured limit has been reached.',

    'patient' => 'Patient',

    'no_evidence' => 'No supporting quote is available. Check this meal against the consultation.',

    'error' => 'We couldn’t prepare the plan. Your previous draft and edits are still available. Try again only when you choose.',

    'validation' => 'Review the consultation, consent and generation options before continuing.',

    'fields' => [

        'plan_title' => 'Plan title',

        'plan_summary' => 'Plan summary',

        'primary_goals' => 'Goals',

        'dietary_preferences' => 'Dietary preferences',

        'allergies_and_intolerances' => 'Allergies and intolerances',

        'foods_to_prioritize' => 'Foods to prioritize',

        'foods_or_patterns_to_limit' => 'Foods or patterns to limit',

        'hydration_guidance' => 'Hydration guidance',

        'meal_structure' => 'Meal structure',

        'daily_notes' => 'Daily notes',

        'monitoring_items' => 'Monitoring',

        'follow_up' => 'Follow-up',

        'practitioner_notes' => 'Practitioner notes',

        'uncertain_or_missing_information' => 'Uncertain or missing information',

    ],

    'meal_types' => [

        'breakfast' => 'Breakfast',

        'morning_snack' => 'Morning snack',

        'lunch' => 'Lunch',

        'afternoon_snack' => 'Afternoon snack',

        'dinner' => 'Dinner',

        'evening_snack' => 'Evening snack',

    ],

    'units' => [

        'g' => 'g',

        'kg' => 'kg',

        'ml' => 'ml',

        'l' => 'l',

        'tsp' => 'teaspoon',

        'tbsp' => 'tablespoon',

        'cup' => 'cup',

        'piece' => 'piece',

        'portion' => 'portion',

        'pinch' => 'pinch',

    ],

    'flags' => [

        'restriction' => 'An ingredient may conflict with an explicit restriction. Check and correct the meal.',

        'preference' => 'An ingredient may conflict with the documented food preference.',

        'evidence' => 'Supporting evidence needs practitioner review.',

        'portion' => 'Check quantities or guidance that were not explicitly supported.',

    ],

    'errors' => [

        'validation' => 'Review the consultation, consent and generation options before continuing.',

        'generation' => 'We couldn’t prepare the plan. Your previous draft and edits are still available. Try again only when you choose.',

    ],

    'regenerate_confirm' => 'Generate a new plan? Your current draft will be kept until the new plan is ready.',

    'regenerate_meal_confirm' => 'Generate a new version of this meal? Your current meal will be kept until the new version is ready.',

    'patient_preview' => [

        'title' => 'Nutrition Plan',

        'open' => 'Preview for Patient',

        'edit' => 'Edit Plan',

        'print' => 'Print Preview',

        'share_notes' => 'Include practitioner notes in the patient preview (off by default).',

        'development_notice' => 'Not sent to the patient.',

        'goals' => 'Your goals',

        'meals' => 'Your meals',

        'ingredients' => 'Ingredients',

        'portions' => 'Portion guidance',

        'preparation' => 'Preparation',

        'notes' => 'Helpful notes',

        'hydration' => 'Hydration',

        'monitoring' => 'What to keep track of',

        'next_steps' => 'Next steps',

        'dietary_information' => 'Important dietary information',

        'preferences' => 'Your food preferences',

        'prioritize' => 'Foods to include',

        'limit' => 'Foods and habits to limit',

        'routine' => 'Your meal routine',

        'shared_note' => 'A note from your practitioner',

    ],

];
