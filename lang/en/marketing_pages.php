<?php

return [
    'shared' => [
        'planned' => 'Planned capabilities',
        'demo' => 'Request a demo',
        'how' => 'See the journey',
        'features' => 'Explore the features',
        'cta_kicker' => 'Your practice is our starting point',
        'cta_title' => 'Imagine a simpler working day with Sève.',
        'cta_copy' => 'Explore the project and what future access could look like. Demo requests are not open yet.',
        'cta_label' => 'Explore future access',
        'faq_kicker' => 'Your questions',
        'faq_title' => 'A few things to know before you start.',
        'sample' => 'Illustrative interface',
        'step' => 'Step',
        'comparison_hint' => 'On smaller screens, scroll the table horizontally.',
        'tbc' => 'To be confirmed',
        'coming' => 'Pricing coming soon',
        'provisional' => 'Illustrative categories',
        'info' => 'Explore future access',
    ],
    'features' => [
        'meta_title' => 'Features — Sève, your nutrition practice assistant',
        'meta_description' => 'Explore Sève’s planned capabilities: AI consultation assistance, patient records, structured notes, appointments and nutrition plans.',
        'kicker' => 'The features of Sève',
        'title' => 'From the first conversation to the next follow-up.',
        'intro' => 'Sève is being built around your practice: fewer scattered tasks, clearer documentation and useful information where you need it.',
        'ai' => [
            'kicker' => '01 · The consultation assistant',
            'title' => 'From conversation to notes, with your review at every stage.',
            'copy' => 'A workflow designed to turn consultation content into a useful draft. No recording or AI processing takes place in this preview.',
            'steps' => [
                'Start the consultation in the patient’s context.',
                'Explain the process and obtain patient consent.',
                'Record or upload the consultation audio.',
                'Prepare a transcript of the conversation.',
                'Organise the information into structured draft notes.',
                'Review, correct and complete the draft.',
                'After approval, save the note to the patient record.',
            ],
        ],
        'patient' => [
            'kicker' => '02 · Patient records',
            'title' => 'Useful information, with the context that matters.',
            'copy' => 'A record designed to help you prepare consultations and follow the care journey without multiplying tools.',
            'items' => [
                'Patient profiles and contact details.',
                'Dietary preferences, allergies and relevant health information.',
                'Consultation history, goals and progress.',
                'Documents and notes linked to the care journey.',
            ],
        ],
        'notes' => [
            'kicker' => '03 · Clinical documentation',
            'title' => 'Structure for your notes. Your expertise for their content.',
            'copy' => 'Sève plans to offer templates suited to nutrition practice. Generated wording remains a proposal to verify, never an automatically validated diagnosis or clinical decision.',
            'items' => [
                'Consultation summaries and structured nutrition assessments.',
                'SOAP and ADIME-style documentation.',
                'Help drafting nutrition diagnoses and PES statements, under your control.',
                'Recommendations, goals, action items and follow-up summaries.',
            ],
        ],
        'appointments' => [
            'kicker' => '04 · Appointments and follow-ups',
            'title' => 'Keep the next step in view.',
            'copy' => 'A connected way to organise your schedule and follow-up work, from the appointment to the task to revisit.',
            'items' => [
                'A calendar and preparation for upcoming consultations.',
                'Scheduling and appointment history.',
                'Planned follow-up tasks and patient reminders.',
                'Reference points to coordinate actions after the conversation.',
            ],
        ],
        'plans' => [
            'kicker' => '05 · Nutrition plans',
            'title' => 'Guidance shaped around each person.',
            'copy' => 'Personalised plans to turn agreed goals into clear support. AI may help prepare some content; the professional adjusts and approves it.',
            'items' => [
                'Dietary goals and meal-plan organisation.',
                'Versions and revisions throughout follow-up care.',
                'Nutritionist approval before sharing.',
                'Documents designed to be understood by patients.',
            ],
        ],
        'documents' => [
            'kicker' => '06 · Documents and communication',
            'title' => 'Extend care with the right resources.',
            'copy' => 'Find useful documents and prepare communication that fits the patient’s care journey.',
            'items' => [
                'Consultation reports and patient summaries.',
                'Downloadable documents and referral letters.',
                'Follow-up instructions and shared resources.',
                'Planned patient communication, with details to be confirmed before launch.',
            ],
        ],
        'benefits_title' => 'Organisation that makes room for your attention.',
        'benefits_copy' => 'Sève’s ambition is to ease administration, organise information, support more consistent notes and simplify follow-ups, leaving more space for care.',
        'benefits' => [
            'Less administration',
            'Better organised records',
            'More consistent notes',
            'Simpler follow-ups',
            'More time for care',
        ],
    ],
    'how' => [
        'meta_title' => 'How it works — The Sève journey',
        'meta_description' => 'Explore the planned Sève workflow: set up your practice, add patients, hold consultations, review AI drafts and organise follow-up care.',
        'kicker' => 'The journey, step by step',
        'title' => 'Keep the rhythm of your day. Bring clarity to your workflow.',
        'intro' => 'Sève is designed around the familiar stages of a consultation. Here is the intended experience, from setting up your practice to supporting ongoing care.',
        'flow_title' => 'From audio to a draft, then to your approval.',
        'flow' => [
            'Consultation audio',
            'Transcript',
            'AI-assisted analysis',
            'Structured draft',
        ],
        'steps' => [
            [
                'title' => 'Set up the essentials for your practice.',
                'copy' => 'The planned configuration space will help you prepare your way of working before the first consultation.',
                'items' => [
                    'Create your nutritionist account.',
                    'Set up your practice profile and preferences.',
                    'Choose your language and prepare consultation templates.',
                ],
                'mock' => 'setup',
            ],
            [
                'title' => 'Understand each patient in context.',
                'copy' => 'Prepare a coherent record to support the conversations ahead.',
                'items' => [
                    'Add the patient’s profile.',
                    'Record relevant dietary information.',
                    'Bring together previous consultations, goals and history.',
                ],
                'mock' => 'patient',
            ],
            [
                'title' => 'Hold the conversation, with patient consent.',
                'copy' => 'Consent comes before recording. Audio can then be recorded or uploaded as part of the planned workflow.',
                'items' => [
                    'In person: explain the process and obtain agreement.',
                    'Remotely: use a supported audio source after obtaining consent.',
                    'This preview offers neither integrated video consultations nor live audio capture.',
                ],
                'mock' => 'consultation',
            ],
            [
                'title' => 'Find a starting point for your notes.',
                'copy' => 'The planned workflow uses the audio to prepare a transcript, organise information and propose a consultation draft.',
                'items' => [
                    'Revisit the conversation through its transcript.',
                    'Prepare AI-assisted analysis and a summary.',
                    'Organise information using the selected note template.',
                ],
                'mock' => 'notes',
            ],
            [
                'title' => 'Review. Adjust. Approve.',
                'copy' => 'Generated text is not clinical validation. Your review and decision remain essential.',
                'items' => [
                    'Compare the draft with the consultation information.',
                    'Correct errors and complete missing details.',
                    'Approve the content before the planned saving step in the patient record.',
                ],
                'mock' => 'review',
            ],
            [
                'title' => 'Keep care moving between consultations.',
                'copy' => 'Agreed goals and next actions provide a clear thread through the care journey.',
                'items' => [
                    'Revisit the goals and follow-up tasks.',
                    'Prepare the next appointment.',
                    'Adjust the nutrition plan and the patient-facing summary.',
                ],
                'mock' => 'followup',
            ],
        ],
        'faq' => [
            [
                'title' => 'Is Sève intended to replace nutritionists?',
                'body' => 'No. Sève is being designed to help with organisation and drafting. The professional leads the consultation, verifies the content and remains responsible for clinical decisions.',
            ],
            [
                'title' => 'Is the workflow planned for in-person consultations?',
                'body' => 'Yes. Recording or uploading audio after obtaining patient consent is part of the intended workflow. These functions are not active yet.',
            ],
            [
                'title' => 'Will I be able to review and correct generated notes?',
                'body' => 'Yes. Professional review, correction and approval are central to the planned experience. An AI draft will not be presented as clinically verified by default.',
            ],
            [
                'title' => 'Will Sève support French and English?',
                'body' => 'French is the project’s default language. French and English are planned for the interface; this presentation website is already available in both.',
            ],
            [
                'title' => 'What will happen to consultation recordings?',
                'body' => 'Processing, retention, access and deletion arrangements are still being defined. Final policies will be published before the service opens. This preview does not collect audio.',
            ],
            [
                'title' => 'Is Sève available yet?',
                'body' => 'The illustrated workflows show the intended experience. No opening date or access request process has been announced.',
            ],
        ],
    ],
    'pricing' => [
        'meta_title' => 'Pricing — Future Sève plans',
        'meta_description' => 'Explore the possible Sève plan categories. Pricing, included features, terms and usage limits are still to be confirmed before launch.',
        'kicker' => 'An offering in preparation',
        'title' => 'The right setting for your practice.',
        'intro' => 'From solo practice to a team, we are exploring offerings for different ways of working. Prices and terms have not been finalised.',
        'notice' => 'The categories below are illustrative. They are neither a commercial offer nor a commitment to included features.',
        'plans' => [
            [
                'name' => 'Individual practitioner',
                'audience' => 'For professionals working independently.',
                'icon' => 'users',
                'items' => [
                    'Patient records and scheduling envisaged.',
                    'AI-assisted consultation notes.',
                    'Nutrition plans and documents.',
                ],
            ],
            [
                'name' => 'Professional practice',
                'audience' => 'For the organisational needs of a practice.',
                'icon' => 'notes',
                'items' => [
                    'Consultation and follow-up workflows.',
                    'Practice note templates and resources.',
                    'Document and task organisation.',
                ],
            ],
            [
                'name' => 'Clinic / Team',
                'audience' => 'For organisations with several professionals.',
                'icon' => 'chart',
                'items' => [
                    'Professional collaboration envisaged.',
                    'Access and administrative organisation.',
                    'Team arrangements to be defined.',
                ],
            ],
        ],
        'entitlements' => 'Capabilities under consideration; availability by plan is to be confirmed.',
        'comparison_kicker' => 'Compare the capabilities under consideration',
        'comparison_title' => 'Clarity comes first.',
        'comparison_copy' => 'Feature allocation, usage limits and team arrangements will be explained before any subscription becomes available.',
        'comparison_caption' => 'Illustrative comparison of future plan categories',
        'capability' => 'Proposed capability',
        'rows' => [
            'Patient management',
            'Appointment management',
            'AI consultation notes',
            'Audio transcription',
            'Consultation templates',
            'Nutrition plans',
            'Document management',
            'Team collaboration',
            'Administrative controls',
        ],
        'faq' => [
            [
                'title' => 'When will Sève pricing be available?',
                'body' => 'The offering is still being defined. Prices and terms will be published before subscriptions open. No date has been confirmed.',
            ],
            [
                'title' => 'Is a plan for individual practitioners being considered?',
                'body' => 'Yes. Solo practice is one of the use cases being explored. Features, pricing and terms for a possible plan remain to be defined.',
            ],
            [
                'title' => 'Are team subscriptions planned?',
                'body' => 'Practice and team needs are being considered in the design. Collaboration, billing and access management arrangements remain to be confirmed.',
            ],
            [
                'title' => 'Will AI transcription have usage limits?',
                'body' => 'Quotas, limits and any related billing arrangements have not been defined yet. They will be communicated clearly before any subscription.',
            ],
            [
                'title' => 'Can I request a demonstration?',
                'body' => 'The website lets you explore the planned workflow and product previews. Demo booking and access requests are not open yet.',
            ],
            [
                'title' => 'Will subscriptions be billed in euros?',
                'body' => 'The initial launch is aimed at France. Billing currency, taxes, billing periods and contractual terms will be confirmed with the final offering.',
            ],
        ],
        'cta_title' => 'Explore the future offering for your practice.',
        'cta_copy' => 'See where the project stands and what future access could look like. No payments or subscriptions are available on this website.',
    ],
    'mock' => [
        'setup_title' => 'Practice setup',
        'patient_title' => 'Patient profile',
        'calendar_title' => 'Practice schedule',
        'notes_title' => 'Consultation draft',
        'review_title' => 'Professional review',
        'plan_title' => 'Nutrition plan',
        'documents_title' => 'Care documents',
        'followup_title' => 'Next steps',
        'practice' => 'Camille Bernard’s practice',
        'setup_rows' => [
            [
                'label' => 'Practice profile',
                'value' => 'Nutrition practice · Example',
            ],
            [
                'label' => 'Preferences',
                'value' => 'In-person and remote consultations',
            ],
            [
                'label' => 'Language',
                'value' => 'Français / English',
            ],
            [
                'label' => 'Templates',
                'value' => 'SOAP · ADIME · Free-form note',
            ],
        ],
        'patient_name' => 'Léa Martin',
        'patient_subtitle' => 'Illustrative record · Nutrition follow-up',
        'patient_rows' => [
            [
                'label' => 'Contact details',
                'value' => 'lea.martin@example.test',
            ],
            [
                'label' => 'Dietary preferences',
                'value' => 'To discuss with the patient',
            ],
            [
                'label' => 'Allergies / health',
                'value' => 'Information to verify in consultation',
            ],
            [
                'label' => 'Agreed goal',
                'value' => 'Establish a more regular meal routine',
            ],
        ],
        'history' => 'History',
        'history_items' => [
            'Initial assessment · Notes to review',
            'Nutrition follow-up · Goals to revisit',
        ],
        'patient_tabs' => [
            'Profile',
            'Consultations',
            'Documents',
        ],
        'week' => 'Illustrative week',
        'days' => [
            'Mon',
            'Tue',
            'Wed',
            'Thu',
            'Fri',
        ],
        'slots' => [
            [
                'time' => '09:30',
                'name' => 'Léa Martin',
                'type' => 'Follow-up',
            ],
            [
                'time' => '11:00',
                'name' => 'Nora Petit',
                'type' => 'Initial assessment',
            ],
            [
                'time' => '14:00',
                'name' => 'Alex Moreau',
                'type' => 'Follow-up',
            ],
        ],
        'next_visit' => 'Next appointment',
        'next_visit_value' => 'Thursday · 10:30 am',
        'task' => 'Review the plan before the follow-up',
        'note_formats' => 'Planned templates: SOAP · ADIME',
        'draft' => 'AI draft · Not approved',
        'reviewed' => 'Reviewed version · Example',
        'note_sections' => [
            [
                'label' => 'Context and assessment',
                'value' => 'Irregular meals reported during working days.',
            ],
            [
                'label' => 'Discussed goal',
                'value' => 'Plan a lunch on working days.',
            ],
            [
                'label' => 'PES statement',
                'value' => 'To be completed and checked by the professional.',
            ],
            [
                'label' => 'Actions and follow-up',
                'value' => 'Revisit the agreed routine at the next conversation.',
            ],
        ],
        'draft_quote' => 'Lunch is eaten every day.',
        'correction' => 'Lunch is sometimes skipped on working days.',
        'correction_reason' => 'An example correction after comparing with the transcript.',
        'review_rule' => 'Approval remains the professional’s decision.',
        'no_auto' => 'No automatic validation',
        'revision' => 'Working version · Approval required',
        'plan_items' => [
            'Goal: establish a regular routine.',
            'Meal organisation: personalise together.',
            'Revision: adjust at the next follow-up.',
        ],
        'approval' => 'Nutritionist approval before sharing.',
        'document_items' => [
            [
                'name' => 'Consultation summary',
                'type' => 'PDF · Preview',
            ],
            [
                'name' => 'Referral letter',
                'type' => 'Document · Draft',
            ],
            [
                'name' => 'Follow-up instructions',
                'type' => 'Patient document · To review',
            ],
        ],
        'followup_items' => [
            'Revisit the agreed goal',
            'Adjust the nutrition plan',
            'Prepare the patient summary',
        ],
        'patient_summary' => 'Patient summary',
        'patient_summary_copy' => 'Agreed goals and next steps, written to be understood.',
    ],
];

