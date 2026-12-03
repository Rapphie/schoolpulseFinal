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

    /*
    |--------------------------------------------------------------------------
    | Prediction Analytics (Python)
    |--------------------------------------------------------------------------
    |
    | The local Python service that produces student risk predictions and
    | feature tables. Configure via PREDICTION_SERVICE_URL so deployments
    | beyond localhost do not silently hit the fallback address.
    |
    */

    'prediction' => [
        'url' => env('PREDICTION_SERVICE_URL', 'http://127.0.0.1:8001'),
        'timeout' => [
            'batch' => (int) env('PREDICTION_TIMEOUT_BATCH', 8),
            'single' => (int) env('PREDICTION_TIMEOUT_SINGLE', 5),
            'tables' => (int) env('PREDICTION_TIMEOUT_TABLES', 15),
            'health' => (int) env('PREDICTION_TIMEOUT_HEALTH', 2),
        ],
    ],

    'features' => [
        'model_version' => env('FEATURE_MODEL_VERSION'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
