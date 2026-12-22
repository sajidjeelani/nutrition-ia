<?php

return [
    // Single registry for routing and language controls; replace with a settings
    // provider in a later phase when database-managed languages are introduced.
    'default' => 'fr',
    'supported' => [
        'fr' => ['label' => 'Français', 'short' => 'FR'],
        'en' => ['label' => 'English', 'short' => 'EN'],
    ],
];
