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

    'mobile_api' => [
        'base_url' => env('MOBILE_API_BASE_URL', 'https://api.mobileapi.dev'),
        'key' => env('MOBILE_API_KEY'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('GEMINI_TIMEOUT', 20),
    ],

    'tavily' => [
    'api_key' => env('TAVILY_API_KEY'),
    'base_url' => env(
        'TAVILY_BASE_URL',
        'https://api.tavily.com'
    ),
    'timeout' => (int) env('TAVILY_TIMEOUT', 30),
    'connect_timeout' => (int) env(
        'TAVILY_CONNECT_TIMEOUT',
        5
    ),
],

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'connect_timeout' => (int) env('OPENROUTER_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 20),
    ],
];
