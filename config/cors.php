<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    | Configured for React frontend with credentials support
    |--------------------------------------------------------------------------
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:3000',   // React dev server (CRA)
        'http://localhost:5173',   // Vite dev server
        'http://127.0.0.1:3000',
        'http://127.0.0.1:5173',
        // Add your production domain here:
        // 'https://yourcrm.example.com',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    /*
     * Allow credentials (cookies, authorization headers) for Sanctum SPA auth.
     * Required for withCredentials: true on the React side.
     */
    'supports_credentials' => true,

];