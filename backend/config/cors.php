<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [ 
        env('VITE_API_URL'), 
        '*', 
        'http://localhost:9010', 
        'http://localhost:8091', 
        'http://localhost:8000', 
        'http://95.163.228.196:9010', 
        'http://95.163.228.196:8091', 
        'http://95.163.228.196:8000', 
        'https://95.163.228.196:9010', 
        'https://95.163.228.196:8091', 
        'https://95.163.228.196:8000' 
    ],
    
    'allowed_origins_patterns' => [
        '*.ngrok.io',
        '*.ngrok-free.dev',
        '*.serveo.net',
        '*.loca.lt',
    ],

    'allowed_headers' => ['Origin', 'X-Requested-With', 'Content-Type', 'Accept', 'Authorization', 'X-CSRF-TOKEN'],

    'exposed_headers' => ['Content-Length', 'Content-Range', 'Authorization'],

    'max_age' => 3600,

    'supports_credentials' => true,

]; 