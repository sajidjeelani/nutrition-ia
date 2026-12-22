<?php

return [
    'title' => 'Help & FAQ',
    'eyebrow' => 'Sève guide',
    'sections_label' => 'Help topics',
    'on_this_page' => 'On this page',
    'practitioner' => [
        'heading' => 'Practitioner help',
        'intro' => 'A practical guide to managing patients, recording consultations, preparing care plans and sharing information with patients.',
        'sections' => [
            [
                'title' => 'Getting started',
                'items' => [
                    ['question' => 'Where do I begin?', 'answer' => 'Open Patients to find or add a patient. Open AI Consultations to see consultations already in progress or start one from a patient record. Use the menu on the left to move between these areas.', 'route' => 'clinical.patients.index', 'link' => 'Open patients'],
                    ['question' => 'How do I change language or my account details?', 'answer' => 'Use the FR/EN switch in the sidebar. Open My account from the sidebar or your profile menu to update your name, preferred language and password.', 'route' => 'account.show', 'link' => 'Open my account'],
                ],
            ],
            [
                'title' => 'Patients and portal access',
                'items' => [
                    ['question' => 'How do I add or update a patient?', 'answer' => 'In Patients, select Add patient and save their details. Open a patient to see their clinical record; use Edit patient to correct profile information. Archiving hides a patient from active follow-up while retaining their history.', 'route' => 'clinical.patients.index', 'link' => 'Manage patients'],
                    ['question' => 'How does a patient get portal access?', 'answer' => 'Open the patient record, then Patient portal access. Confirm the intended email and create an invitation. The patient follows the activation link, sets a password and signs in to the separate patient portal. Creating a patient record alone does not create a portal login.', 'route' => 'clinical.patients.index', 'link' => 'Open patients'],
                    ['question' => 'Can I suspend or reactivate portal access?', 'answer' => 'Use Patient portal access in the patient record. Suspended access blocks sign-in without deleting clinical information. A closed portal account requires a separately approved practice process before reopening.'],
                ],
            ],
            [
                'title' => 'Consultations and recording',
                'items' => [
                    ['question' => 'How do I start a consultation?', 'answer' => 'Open a patient and create a consultation. The consultation workspace contains recording controls and an editable transcript. Check that you have the correct patient before recording or saving.', 'route' => 'clinical.consultations.index', 'link' => 'Open consultations'],
                    ['question' => 'How do I record or upload audio?', 'answer' => 'In the consultation workspace, record the required audio authorisation under your practice policy, then select Record or Upload audio. When recording ends, wait for transcription. If it fails, you can retry while the audio remains on the page. Raw audio is temporary and may be lost when you leave or reload.'],
                    ['question' => 'What should I do with a transcript?', 'answer' => 'Read the transcript, correct speech-recognition errors in the text area and select Save transcript. Confirm the text belongs to the selected patient before generating a note or care plan. A transcript is source material, not an approved clinical assessment.'],
                ],
            ],
            [
                'title' => 'Notes and care plans',
                'items' => [
                    ['question' => 'What happens after I save a transcript?', 'answer' => 'From the consultation workspace, choose Generate consultation note or Generate Care Plan. The AI prepares a draft from the saved transcript. Check the content against the consultation and correct unsupported or inaccurate details before using it.'],
                    ['question' => 'How do I prepare and share a nutrition plan?', 'answer' => 'Open the consultation’s nutrition plans, generate or create a draft, edit the goals, days, meals and ingredients, then Save draft. Approving saves a fixed version that can be shown in the patient portal. Review restrictions, portions and warnings before approval.', 'route' => 'clinical.consultations.index', 'link' => 'Open consultations'],
                    ['question' => 'Why are nutrient totals missing from a plan?', 'answer' => 'Meal names and ingredient text alone do not provide a calculated composition. In the draft plan, match each ingredient to a Ciqual food and enter the edible weight in grams. The 0 of N count means no ingredients have both values. The standalone Food calculator does not update plan ingredients.', 'route' => 'clinical.nutrition.index', 'link' => 'Open nutrition tools'],
                ],
            ],
            [
                'title' => 'Nutrition tools',
                'items' => [
                    ['question' => 'How do I use the Food calculator?', 'answer' => 'Search for a food name or Ciqual code, add the food, enter the edible portion in grams and select Calculate composition. The results open in a dialog. Add several foods to estimate a recipe. Missing or trace values are not treated as zero.', 'route' => 'clinical.nutrition.index', 'link' => 'Open food calculator'],
                    ['question' => 'Does Ciqual decide what a patient should eat?', 'answer' => 'No. Ciqual supplies average food-composition values. Use the figures as a reference alongside your professional assessment, the patient’s circumstances and the actual portion or product.'],
                ],
            ],
            [
                'title' => 'Documents and follow-up',
                'items' => [
                    ['question' => 'How do I make a document for a patient?', 'answer' => 'Open Documents from a consultation. The consultation summary is prepared from saved consultation information in one editable field. Add any extra details, then choose Save as draft or Save & Share With Patient. A draft is private; a shared document appears in the patient portal.'],
                    ['question' => 'Where do patient check-ins appear?', 'answer' => 'A patient can record meal, goal and daily check-ins for an approved plan. Review the saved updates from the patient record before the next consultation. Check-ins are patient-reported information and should be discussed with the patient.'],
                ],
            ],
            [
                'title' => 'Security and privacy',
                'items' => [
                    ['question' => 'How do I protect my account?', 'answer' => 'Use a strong password, keep your authenticator and recovery codes private, and sign out on shared computers. My account links to account security for multi-factor settings and trusted devices.', 'route' => 'account.show', 'link' => 'Open my account'],
                    ['question' => 'What if a patient requests a copy or removal of data?', 'answer' => 'Use your practice’s privacy process and the Privacy & Data area rather than deleting information informally. Some clinical records and audit entries can be subject to retention or access controls.'],
                ],
            ],
        ],
    ],
    'patient' => [
        'heading' => 'Patient portal help',
        'intro' => 'Find your shared plan, record how your day went and manage your account in a few simple steps.',
        'sections' => [
            [
                'title' => 'Access and navigation',
                'items' => [
                    ['question' => 'How do I access my portal?', 'answer' => 'Your practitioner sends an invitation for your patient account. Open the activation link, choose a password and sign in. Having a patient record at the practice does not automatically create a portal login.'],
                    ['question' => 'What is on the Today page?', 'answer' => 'Today shows your latest approved nutrition plan, recent check-ins and documents that your practitioner has shared with you. If nothing appears yet, your practitioner may still be preparing it.', 'route' => 'patient.home', 'link' => 'Go to Today'],
                    ['question' => 'Can I use the portal in French or English?', 'answer' => 'Yes. Use the FR/EN switch at the top of the page. This changes the interface language; text written in a plan or document may remain in the language in which your practitioner prepared it.'],
                ],
            ],
            [
                'title' => 'Your nutrition plan',
                'items' => [
                    ['question' => 'Where can I see my meals and goals?', 'answer' => 'Open My nutrition plan to read the approved plan shared by your practitioner. Meals are arranged by day and meal time, with the foods and instructions underneath. Ask your practitioner about anything unclear before changing your care routine.', 'route' => 'patient.plan', 'link' => 'View my plan'],
                    ['question' => 'Why might a nutrient value be unavailable?', 'answer' => 'A nutrient total needs a matched Ciqual food and a measured edible portion for each ingredient. Missing values are left unavailable rather than guessed. Your practitioner can explain how the plan applies to you.'],
                ],
            ],
            [
                'title' => 'Check-ins',
                'items' => [
                    ['question' => 'How do I record a meal check-in?', 'answer' => 'Open My check-ins, choose a date and select how each breakfast, lunch or dinner went. You can add an optional comment. Record your goal and overall day in the same form, then select Save check-ins. Your entries are saved only after you press the button.', 'route' => 'patient.progress', 'link' => 'Open my check-ins'],
                    ['question' => 'Can I correct a check-in?', 'answer' => 'Yes. Return to the same date, change a status or comment and save again. Your saved entry for that date is updated. If a date is outside the plan period, it cannot be selected.'],
                    ['question' => 'Who sees my check-ins?', 'answer' => 'Your practice can review the saved check-ins to discuss your progress at follow-up. They are your observations, not an automatic diagnosis or a change to your approved plan.'],
                ],
            ],
            [
                'title' => 'Documents, account and privacy',
                'items' => [
                    ['question' => 'Where are my documents?', 'answer' => 'Documents shared with me appears on Today. Only documents your practitioner has saved and shared for you appear there; private drafts do not.', 'route' => 'patient.home', 'link' => 'Open Today'],
                    ['question' => 'How do I change my details or password?', 'answer' => 'Open My account to update your display name, preferred language or password. Keep your sign-in details private and sign out when using a shared device.', 'route' => 'patient.account.show', 'link' => 'Open my account'],
                    ['question' => 'How do I make a privacy request?', 'answer' => 'Open Privacy & Data to view the available request options and their status. If you need help with your care or portal access, contact your practitioner directly.', 'route' => 'patient.privacy.index', 'link' => 'Open Privacy & Data'],
                ],
            ],
        ],
    ],
];
