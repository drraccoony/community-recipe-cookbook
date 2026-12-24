<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'mnfurs' => [
        'issuer' => env('MNFURS_OIDC_ISSUER'),
        'client_id' => env('MNFURS_OIDC_CLIENT_ID'),
        'client_secret' => env('MNFURS_OIDC_CLIENT_SECRET'),
        // Only "openid" is needed to log in. "email" fills in the member's email address, and
        // "roles" lets mnfurs.org decide who is an admin.
        'scopes' => env('MNFURS_OIDC_SCOPES', 'openid'),

        // WordPress role slugs, comma separated, whose members may use the cookbook admin area.
        'admin_roles' => array_values(array_filter(array_map('trim', explode(',', env('MNFURS_OIDC_ADMIN_ROLES', 'administrator'))))),
    ],

];
