<?php

return [
    'title' => 'Aide et FAQ',
    'eyebrow' => 'Guide Sève',
    'sections_label' => 'Rubriques d’aide',
    'on_this_page' => 'Sur cette page',
    'practitioner' => [
        'heading' => 'Aide pour les praticiens',
        'intro' => 'Un guide pratique pour gérer les patients, enregistrer les consultations, préparer les plans nutritionnels et partager des informations.',
        'sections' => [
            [
                'title' => 'Premiers pas',
                'items' => [
                    ['question' => 'Par où commencer ?', 'answer' => 'Ouvrez Patients pour rechercher ou ajouter un patient. Ouvrez Consultations IA pour retrouver les consultations en cours, ou démarrez-en une depuis la fiche d’un patient. Utilisez le menu latéral pour naviguer.', 'route' => 'clinical.patients.index', 'link' => 'Ouvrir les patients'],
                    ['question' => 'Comment changer de langue ou modifier mon compte ?', 'answer' => 'Utilisez le sélecteur FR/EN du menu latéral. Ouvrez Mon compte depuis ce menu ou depuis votre profil pour modifier votre nom, votre langue préférée et votre mot de passe.', 'route' => 'account.show', 'link' => 'Ouvrir mon compte'],
                ],
            ],
            [
                'title' => 'Patients et accès au portail',
                'items' => [
                    ['question' => 'Comment ajouter ou modifier un patient ?', 'answer' => 'Dans Patients, sélectionnez Ajouter un patient et enregistrez ses informations. Ouvrez sa fiche pour consulter son dossier, puis utilisez Modifier le patient pour corriger son profil. L’archivage le retire du suivi actif tout en conservant son historique.', 'route' => 'clinical.patients.index', 'link' => 'Gérer les patients'],
                    ['question' => 'Comment un patient accède-t-il à son portail ?', 'answer' => 'Ouvrez sa fiche, puis Accès au portail patient. Confirmez l’adresse e-mail prévue et créez une invitation. Le patient ouvre le lien d’activation, choisit un mot de passe et se connecte à son espace. La création de sa fiche ne crée pas automatiquement un compte.', 'route' => 'clinical.patients.index', 'link' => 'Ouvrir les patients'],
                    ['question' => 'Puis-je suspendre ou réactiver l’accès au portail ?', 'answer' => 'Utilisez Accès au portail patient dans sa fiche. La suspension bloque la connexion sans supprimer les informations cliniques. La réouverture d’un compte clôturé exige une procédure distincte approuvée par le cabinet.'],
                ],
            ],
            [
                'title' => 'Consultations et enregistrement',
                'items' => [
                    ['question' => 'Comment démarrer une consultation ?', 'answer' => 'Ouvrez la fiche du patient et créez une consultation. L’espace de consultation contient les commandes d’enregistrement et une transcription modifiable. Vérifiez le patient sélectionné avant d’enregistrer ou de sauvegarder.', 'route' => 'clinical.consultations.index', 'link' => 'Ouvrir les consultations'],
                    ['question' => 'Comment enregistrer ou importer un audio ?', 'answer' => 'Dans l’espace de consultation, consignez l’autorisation d’enregistrement requise par la politique du cabinet, puis choisissez Enregistrer ou Importer un audio. Attendez la transcription à la fin de l’enregistrement. En cas d’échec, vous pouvez réessayer tant que l’audio reste sur la page. L’audio brut est temporaire et peut être perdu en quittant ou rechargeant la page.'],
                    ['question' => 'Que faire après la transcription ?', 'answer' => 'Lisez le texte, corrigez les erreurs de reconnaissance vocale dans la zone de saisie et choisissez Enregistrer la transcription. Vérifiez qu’elle concerne le bon patient avant de générer une note ou un plan. La transcription est une source, pas une évaluation clinique validée.'],
                ],
            ],
            [
                'title' => 'Notes et plans nutritionnels',
                'items' => [
                    ['question' => 'Que faire après avoir enregistré la transcription ?', 'answer' => 'Depuis l’espace de consultation, choisissez Générer une note de consultation ou Générer un plan de soins. L’IA prépare un brouillon à partir de la transcription enregistrée. Comparez-le à la consultation et corrigez les éléments inexacts ou non étayés avant de l’utiliser.'],
                    ['question' => 'Comment préparer et partager un plan nutritionnel ?', 'answer' => 'Ouvrez les plans nutritionnels de la consultation, générez ou créez un brouillon, modifiez les objectifs, les jours, les repas et les ingrédients, puis enregistrez le brouillon. La validation fige une version qui peut apparaître dans le portail patient. Vérifiez les restrictions, les portions et les avertissements avant de valider.', 'route' => 'clinical.consultations.index', 'link' => 'Ouvrir les consultations'],
                    ['question' => 'Pourquoi les totaux nutritionnels sont-ils absents ?', 'answer' => 'Le nom du repas et le texte des ingrédients ne suffisent pas au calcul. Dans le brouillon, associez chaque ingrédient à un aliment Ciqual et indiquez le poids comestible en grammes. Le compteur 0 sur N signifie qu’aucun ingrédient ne possède ces deux valeurs. Le calculateur indépendant ne modifie pas le plan.', 'route' => 'clinical.nutrition.index', 'link' => 'Ouvrir les outils nutrition'],
                ],
            ],
            [
                'title' => 'Outils nutrition',
                'items' => [
                    ['question' => 'Comment utiliser le calculateur alimentaire ?', 'answer' => 'Recherchez un nom d’aliment ou un code Ciqual, ajoutez l’aliment, indiquez la partie comestible en grammes et choisissez Calculer la composition. Les résultats s’ouvrent dans une fenêtre. Vous pouvez ajouter plusieurs aliments pour estimer une recette. Les valeurs manquantes ou à l’état de trace ne sont pas assimilées à zéro.', 'route' => 'clinical.nutrition.index', 'link' => 'Ouvrir le calculateur'],
                    ['question' => 'Ciqual décide-t-il de ce que le patient doit manger ?', 'answer' => 'Non. Ciqual fournit des valeurs moyennes de composition. Interprétez-les avec votre évaluation professionnelle, la situation du patient et la portion ou le produit réellement consommé.'],
                ],
            ],
            [
                'title' => 'Documents et suivi',
                'items' => [
                    ['question' => 'Comment créer un document pour un patient ?', 'answer' => 'Ouvrez Documents depuis une consultation. Le résumé est préparé à partir des informations enregistrées et peut être modifié dans un seul champ. Ajoutez des détails complémentaires, puis choisissez Enregistrer comme brouillon ou Enregistrer et partager avec le patient. Un brouillon reste privé ; un document partagé apparaît dans le portail patient.'],
                    ['question' => 'Où consulter les suivis du patient ?', 'answer' => 'Le patient peut enregistrer des suivis de repas, d’objectifs et de journée pour un plan validé. Consultez ces informations depuis sa fiche avant la consultation suivante. Il s’agit d’observations déclarées par le patient, à discuter avec lui.'],
                ],
            ],
            [
                'title' => 'Sécurité et confidentialité',
                'items' => [
                    ['question' => 'Comment protéger mon compte ?', 'answer' => 'Utilisez un mot de passe robuste, gardez votre application d’authentification et vos codes de récupération privés et déconnectez-vous sur un ordinateur partagé. Mon compte donne accès à la sécurité du compte et aux appareils de confiance.', 'route' => 'account.show', 'link' => 'Ouvrir mon compte'],
                    ['question' => 'Que faire si un patient demande une copie ou une suppression de ses données ?', 'answer' => 'Utilisez la procédure de confidentialité du cabinet et la rubrique Confidentialité et données au lieu de supprimer des informations de façon informelle. Certains dossiers cliniques et journaux d’audit peuvent être soumis à des règles de conservation ou d’accès.'],
                ],
            ],
        ],
    ],
    'patient' => [
        'heading' => 'Aide pour l’espace patient',
        'intro' => 'Retrouvez votre plan partagé, indiquez comment se passe votre journée et gérez votre compte en quelques étapes.',
        'sections' => [
            [
                'title' => 'Accès et navigation',
                'items' => [
                    ['question' => 'Comment accéder à mon espace ?', 'answer' => 'Votre praticien vous adresse une invitation. Ouvrez le lien d’activation, choisissez un mot de passe puis connectez-vous. Le fait d’avoir une fiche patient au cabinet ne crée pas automatiquement un accès au portail.'],
                    ['question' => 'Que trouve-t-on sur la page Aujourd’hui ?', 'answer' => 'La page Aujourd’hui présente votre dernier plan nutritionnel validé, vos suivis récents et les documents partagés par votre praticien. Si rien n’apparaît encore, votre praticien prépare peut-être ces éléments.', 'route' => 'patient.home', 'link' => 'Voir Aujourd’hui'],
                    ['question' => 'Puis-je utiliser le portail en français ou en anglais ?', 'answer' => 'Oui. Utilisez le sélecteur FR/EN en haut de la page. Il change la langue de l’interface ; le texte d’un plan ou d’un document peut rester dans la langue choisie par votre praticien lors de sa préparation.'],
                ],
            ],
            [
                'title' => 'Votre plan nutritionnel',
                'items' => [
                    ['question' => 'Où voir mes repas et mes objectifs ?', 'answer' => 'Ouvrez Mon plan nutritionnel pour lire le plan validé et partagé par votre praticien. Les repas sont classés par jour et par moment de la journée ; les aliments et les consignes figurent en dessous. Demandez des précisions à votre praticien avant de modifier vos habitudes de soins.', 'route' => 'patient.plan', 'link' => 'Voir mon plan'],
                    ['question' => 'Pourquoi une valeur nutritionnelle est-elle indisponible ?', 'answer' => 'Un total nécessite un aliment Ciqual correspondant et un poids comestible mesuré pour chaque ingrédient. Les valeurs absentes restent indisponibles plutôt que d’être estimées. Votre praticien peut vous expliquer comment interpréter le plan.'],
                ],
            ],
            [
                'title' => 'Vos suivis',
                'items' => [
                    ['question' => 'Comment renseigner le suivi d’un repas ?', 'answer' => 'Ouvrez Mes suivis, choisissez une date et indiquez comment se sont passés le petit-déjeuner, le déjeuner ou le dîner. Vous pouvez ajouter un commentaire facultatif. Renseignez aussi votre objectif et la journée, puis choisissez Enregistrer les suivis. Rien n’est enregistré avant ce clic.', 'route' => 'patient.progress', 'link' => 'Ouvrir mes suivis'],
                    ['question' => 'Puis-je corriger un suivi ?', 'answer' => 'Oui. Revenez à la même date, modifiez un état ou un commentaire et enregistrez à nouveau. L’entrée déjà enregistrée pour ce jour est mise à jour. Une date hors de la période du plan ne peut pas être sélectionnée.'],
                    ['question' => 'Qui peut voir mes suivis ?', 'answer' => 'Votre cabinet peut consulter les suivis enregistrés pour discuter de vos progrès lors du prochain rendez-vous. Ce sont vos observations, pas un diagnostic automatique ni une modification du plan validé.'],
                ],
            ],
            [
                'title' => 'Documents, compte et confidentialité',
                'items' => [
                    ['question' => 'Où trouver mes documents ?', 'answer' => 'La rubrique Mes documents partagés se trouve sur la page Aujourd’hui. Seuls les documents enregistrés et partagés avec vous par votre praticien y apparaissent ; les brouillons privés restent invisibles.', 'route' => 'patient.home', 'link' => 'Voir Aujourd’hui'],
                    ['question' => 'Comment modifier mes informations ou mon mot de passe ?', 'answer' => 'Ouvrez Mon compte pour modifier votre nom d’affichage, votre langue préférée ou votre mot de passe. Gardez vos identifiants privés et déconnectez-vous sur un appareil partagé.', 'route' => 'patient.account.show', 'link' => 'Ouvrir mon compte'],
                    ['question' => 'Comment déposer une demande concernant mes données ?', 'answer' => 'Ouvrez Confidentialité et données pour consulter les demandes disponibles et leur état. Pour une question sur vos soins ou votre accès au portail, contactez directement votre praticien.', 'route' => 'patient.privacy.index', 'link' => 'Ouvrir Confidentialité et données'],
                ],
            ],
        ],
    ],
];
