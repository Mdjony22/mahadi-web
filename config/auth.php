<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | Dedicated separate account system defaults:
    | - Admins authenticate via 'admin' guard and 'admins' provider.
    | - Agents authenticate via 'agent' guard and 'agents' provider.
    | - Players authenticate via 'player' guard and 'players' provider.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'player'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'players'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Each account type has strictly separate guards and session namespaces:
    | - 'player': Dedicated player accounts
    | - 'admin': Dedicated administrative staff accounts
    | - 'agent': Dedicated agent accounts
    | - 'web': Mapped to players for backward compatibility
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'players',
        ],
        'player' => [
            'driver' => 'session',
            'provider' => 'players',
        ],
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
        'agent' => [
            'driver' => 'session',
            'provider' => 'agents',
        ],
        'referral' => [
            'driver' => 'session',
            'provider' => 'referral_accounts',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | Strictly isolated Eloquent providers for each account type.
    |
    */

    'providers' => [
        'players' => [
            'driver' => 'eloquent',
            'model' => App\Models\Player::class,
        ],
        'admins' => [
            'driver' => 'eloquent',
            'model' => App\Models\Admin::class,
        ],
        'agents' => [
            'driver' => 'eloquent',
            'model' => App\Models\Agent::class,
        ],
        'referral_accounts' => [
            'driver' => 'eloquent',
            'model' => App\Models\ReferralAccount::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    */

    'passwords' => [
        'players' => [
            'provider' => 'players',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
        'admins' => [
            'provider' => 'admins',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
        'agents' => [
            'provider' => 'agents',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
        'referral_accounts' => [
            'provider' => 'referral_accounts',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
