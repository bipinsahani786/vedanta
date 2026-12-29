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

    'phonepe' => [
        'client_id' => env('PHONEPE_CLIENT_ID', env('PHONEPE_MERCHANT_ID', '')),
        'client_secret' => env('PHONEPE_CLIENT_SECRET', env('PHONEPE_SALT_KEY', '')),
        'client_version' => env('PHONEPE_CLIENT_VERSION', '1'),
        'env' => env('PHONEPE_ENV', 'sandbox'),
    ],

    'kraya' => [
        'enabled' => env('KRAYA_ENABLED', false),
        'api_key' => env('KRAYA_API_KEY', ''),
        'leads_url' => env('KRAYA_LEADS_URL', ''),
        'default_country_code' => env('KRAYA_DEFAULT_COUNTRY_CODE', '91'),
        'default_stage' => env('KRAYA_DEFAULT_STAGE', 'New Leads'),
        'default_pipeline' => env('KRAYA_DEFAULT_PIPELINE', 'Leads'),
        'default_sequence' => env('KRAYA_DEFAULT_SEQUENCE', ''),
        'connect_timeout' => (int) env('KRAYA_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('KRAYA_TIMEOUT', 5),

        // Kraya WhatsApp Cloud API
        'whatsapp_enabled' => env('KRAYA_WHATSAPP_ENABLED', true),
        'whatsapp_base_url' => env('KRAYA_WHATSAPP_BASE_URL', 'https://api.kraya-ai.com/api'),
        'whatsapp_token' => env('KRAYA_WHATSAPP_TOKEN', ''),
        'whatsapp_from' => env('KRAYA_WHATSAPP_FROM', '916205222537'),
        'whatsapp_verify_ssl' => env('KRAYA_WHATSAPP_VERIFY_SSL', true),
        'account_status_api_key' => env('KRAYA_ACCOUNT_STATUS_API_KEY', ''),
    ],

];
