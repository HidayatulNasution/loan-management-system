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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'openai' => [
        'api_key'   => env('OPENAI_API_KEY'),
        'base_url'  => env('OPENAI_BASE_URL', 'https://api.openai.com/v1/chat/completions'),
    ],

    'kyc' => [
        'mode' => env('KYC_MODE', 'mock'), // 'mock', 'sandbox', 'production'
        'provider' => env('KYC_PROVIDER', 'fazpass'), // 'fazpass', 'vida'
        'backup_provider' => env('KYC_BACKUP_PROVIDER', 'vida'),
        
        'fazpass' => [
            'api_key' => env('FAZPASS_API_KEY'),
            'api_url' => env('FAZPASS_API_URL', 'https://api.fazpass.com/v1'),
        ],
        
        'vida' => [
            'api_key' => env('VIDA_API_KEY'),
            'api_url' => env('VIDA_API_URL', 'https://api.vida.id/v1'),
        ],
    ],

    'credit_scoring' => [
        'mode' => env('CREDIT_SCORE_MODE', 'mock'), // 'mock', 'sandbox', 'production'
        
        'bpsdata' => [
            'api_key' => env('BPSDATA_API_KEY'),
            'api_url' => env('BPSDATA_API_URL', 'https://api.bpsdata.id/v1'),
        ],
    ],

];

