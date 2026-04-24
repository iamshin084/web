<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenRouter / AI Configuration
    |--------------------------------------------------------------------------
    | Set OPENROUTER_API_KEY in your .env file.
    */

    'api_key'      => env('OPENROUTER_API_KEY', ''),
    'endpoint'     => env('OPENROUTER_ENDPOINT', 'https://openrouter.ai/api/v1/chat/completions'),
    'site_url'     => env('OPENROUTER_SITE_URL', 'http://localhost'),
    'site_name'    => env('OPENROUTER_SITE_NAME', 'LEARNOVA++'),

    'models' => [
        'default'  => env('OPENROUTER_MODEL', 'deepseek/deepseek-chat'),
        'reasoner' => 'deepseek/deepseek-r1',
        'chat'     => 'deepseek/deepseek-chat',
    ],

    'max_tokens'  => (int) env('OPENROUTER_MAX_TOKENS', 2048),
    'temperature' => (float) env('OPENROUTER_TEMPERATURE', 0.7),
    'timeout'     => (int) env('OPENROUTER_TIMEOUT', 60),
];