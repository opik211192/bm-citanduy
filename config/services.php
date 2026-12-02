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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // WhatsApp via WatZap (https://api-docs.watzap.id, channel "WA Unofficial")
    'watzap' => [
        'enabled'    => env('WATZAP_ENABLED', true),
        'base_url'   => env('WATZAP_BASE_URL', 'https://api.watzap.id/v1'),
        'api_key'    => env('WATZAP_API_KEY'),
        'number_key' => env('WATZAP_NUMBER_KEY'),   // nomor pengirim (Number Key di menu Manage Numbers)
        'group_id'   => env('WATZAP_GROUP_ID'),     // grup penerima notifikasi laporan baru (...@g.us)
        'timeout'    => env('WATZAP_TIMEOUT', 15),
    ],

];
