<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'legacy' => [
        // The old fixed temp password that was exposed. Accounts whose hash matches it are forced to reset.
        // Set only in the local/server .env while running the import. Never commit it.
        'burned_password' => env('LEGACY_BURNED_PASSWORD'),
    ],

    'billplz' => [
        // sandbox: https://www.billplz-sandbox.com/api  production: https://www.billplz.com/api
        'base_url' => env('BILLPLZ_BASE_URL', 'https://www.billplz-sandbox.com/api'),
        'api_key' => env('BILLPLZ_API_KEY'),
        'x_signature_key' => env('BILLPLZ_X_SIGNATURE_KEY'),
        'collection_id' => env('BILLPLZ_COLLECTION_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
