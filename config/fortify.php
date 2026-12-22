<?php
return [
    'guard' => 'web', 'username' => 'email', 'views' => false,
    'features' => [\Laravel\Fortify\Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])],
];
