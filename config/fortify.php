<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'home' => '/workspace',
    'lowercase_usernames' => true,
    'limiters' => ['login' => 'login'],
    'features' => array_filter([
        env('ALLOW_REGISTRATION', false) ? Features::registration() : null,
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::twoFactorAuthentication(['confirm' => true, 'secret-length' => 32]),
    ]),
];
