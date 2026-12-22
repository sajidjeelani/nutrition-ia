<?php



return [

    'title' => 'Plan nutritionnel',

    'consultation' => 'Consultation',

    'create' => 'Créer le plan nutritionnel',

    'review_required' => 'Vérifiez chaque section du format de consultation sélectionné avant de créer un plan.',

    'intro' => 'Préparez un brouillon à partir de la consultation vérifiée. Vos modifications sont prioritaires.',

    'days' => 'Durée du plan',

    'day_option' => ':count jour(s)',

    'detail' => 'Détail des repas',

    'simple' => 'Simple',

    'detailed' => 'Détaillé',

    'instructions' => 'Consignes complémentaires',

    'instructions_hint' => 'Par exemple : des petits-déjeuners rapides pour les jours de travail.',

    'draft_notice' => 'Brouillon à vérifier par le praticien. Rien n’est enregistré ni envoyé au patient.',

    'nutrition_pending' => 'Valeurs nutritionnelles non calculées pour le moment.',

    'safety' => 'Vérifiez les restrictions, les étiquettes et les portions avant approbation. Le contrôle du texte ne garantit pas la sécurité des ingrédients.',

    'back' => 'Retour à la consultation',

    'regenerate' => 'Régénérer le plan',

    'generating' => 'Préparation de votre plan…',

    'regenerating_meal' => 'Préparation d’une nouvelle proposition de repas…',

    'day' => 'Jour :number',

    'add_meal' => 'Ajouter un repas',

    'remove_meal' => 'Supprimer le repas',

    'duplicate_meal' => 'Dupliquer le repas',

    'regenerate_meal' => 'Régénérer le repas',

    'meal_type' => 'Repas',

    'meal_title' => 'Titre du repas',

    'description' => 'Description',

    'ingredients' => 'Ingrédients',

    'ingredient' => 'Ingrédient',

    'amount' => 'Quantité',

    'unit' => 'Unité',

    'unspecified' => 'Non précisé',

    'add_ingredient' => 'Ajouter un ingrédient',

    'remove_ingredient' => 'Supprimer l’ingrédient',

    'portion_guidance' => 'Indications de portion',

    'preparation_steps' => 'Étapes de préparation',

    'steps_hint' => 'Une étape par ligne.',

    'notes' => 'Notes du repas',

    'why' => 'Pourquoi ce repas ?',

    'reviewed' => 'Vérifié',

    'needs_changes' => 'À modifier',

    'not_reviewed' => 'Non vérifié',

    'incomplete_meal' => 'Compléter le repas',
    'review_count' => ':done / :total repas vérifiés',

    'approve' => 'Approuver le plan',

    'approval' => 'Ce plan nutritionnel n’a été ni enregistré ni envoyé.',

    'empty' => 'Aucun repas étayé n’a été proposé. Ajoutez un repas manuellement ou précisez les objectifs vérifiés.',

    'stale' => 'La consultation ou les consignes ont changé. Vérifiez la source et régénérez le plan avant de l’approuver.',

    'limit' => 'La limite configurée est atteinte.',

    'patient' => 'Patient',

    'no_evidence' => 'Aucune citation justificative disponible. Vérifiez ce repas au regard de la consultation.',

    'error' => 'Le plan n’a pas pu être préparé. Le brouillon précédent et vos modifications restent disponibles. Relancez uniquement si vous le souhaitez.',

    'validation' => 'Vérifiez la consultation, le consentement et les options de génération avant de continuer.',

    'fields' => [

        'plan_title' => 'Titre du plan',

        'plan_summary' => 'Résumé du plan',

        'primary_goals' => 'Objectifs',

        'dietary_preferences' => 'Préférences alimentaires',

        'allergies_and_intolerances' => 'Allergies et intolérances',

        'foods_to_prioritize' => 'Aliments à privilégier',

        'foods_or_patterns_to_limit' => 'Aliments ou habitudes à limiter',

        'hydration_guidance' => 'Hydratation',

        'meal_structure' => 'Organisation des repas',

        'daily_notes' => 'Notes quotidiennes',

        'monitoring_items' => 'Suivi',

        'follow_up' => 'Prochain suivi',

        'practitioner_notes' => 'Notes du praticien',

        'uncertain_or_missing_information' => 'Informations incertaines ou manquantes',

    ],

    'meal_types' => [

        'breakfast' => 'Petit-déjeuner',

        'morning_snack' => 'Collation du matin',

        'lunch' => 'Déjeuner',

        'afternoon_snack' => 'Collation de l’après-midi',

        'dinner' => 'Dîner',

        'evening_snack' => 'Collation du soir',

    ],

    'units' => [

        'g' => 'g',

        'kg' => 'kg',

        'ml' => 'ml',

        'l' => 'l',

        'tsp' => 'cuillère à café',

        'tbsp' => 'cuillère à soupe',

        'cup' => 'tasse',

        'piece' => 'pièce',

        'portion' => 'portion',

        'pinch' => 'pincée',

    ],

    'flags' => [

        'restriction' => 'Un ingrédient peut contredire une restriction explicite. Vérifiez et corrigez le repas.',

        'preference' => 'Un ingrédient peut contredire une préférence alimentaire documentée.',

        'evidence' => 'Les éléments justificatifs nécessitent une vérification du praticien.',

        'portion' => 'Vérifiez les quantités ou indications qui ne sont pas explicitement étayées.',

    ],

    'errors' => [

        'validation' => 'Vérifiez la consultation, le consentement et les options de génération avant de continuer.',

        'generation' => 'Le plan n’a pas pu être préparé. Le brouillon précédent et vos modifications restent disponibles. Relancez uniquement si vous le souhaitez.',

    ],

    'regenerate_confirm' => 'Générer un nouveau plan ? Votre brouillon actuel sera conservé jusqu’à ce que le nouveau plan soit prêt.',

    'regenerate_meal_confirm' => 'Générer une nouvelle version de ce repas ? Le repas actuel sera conservé jusqu’à ce que la nouvelle version soit prête.',

    'patient_preview' => [

        'title' => 'Plan nutritionnel',

        'open' => 'Aperçu patient',

        'edit' => 'Modifier le plan',

        'print' => 'Aperçu avant impression',

        'share_notes' => 'Inclure les notes du praticien dans l’aperçu patient (désactivé par défaut).',

        'development_notice' => 'Non envoyé au patient.',

        'goals' => 'Vos objectifs',

        'meals' => 'Vos repas',

        'ingredients' => 'Ingrédients',

        'portions' => 'Conseils sur les portions',

        'preparation' => 'Préparation',

        'notes' => 'Conseils utiles',

        'hydration' => 'Hydratation',

        'monitoring' => 'Les points à suivre',

        'next_steps' => 'Prochaines étapes',

        'dietary_information' => 'Informations alimentaires importantes',

        'preferences' => 'Vos préférences alimentaires',

        'prioritize' => 'Les aliments à privilégier',

        'limit' => 'Les aliments et habitudes à limiter',

        'routine' => 'Votre rythme de repas',

        'shared_note' => 'Un mot de votre praticien',

    ],

];
