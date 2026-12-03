<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | Boogle renders its pages in the browser: the panel sits behind a login,
    | so there is nothing for a crawler to read and no Node process to run
    | next to PHP on the server.
    |
    */

    'ssr' => [
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', false),
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
        'ensure_bundle_exists' => true,
        'throw_on_error' => false,
    ],

    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [resource_path('js/pages')],
        'extensions' => ['tsx', 'ts'],
    ],

    'testing' => [
        'ensure_pages_exist' => true,
    ],

    'expose_shared_prop_keys' => true,

    'store_previous_url' => false,

    'history' => [
        // Page data in the browser history is encrypted, so the back button shows nothing after a sign-out.
        // Only over HTTPS (and on localhost): see HandleInertiaRequests::handle().
        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', true),
    ],

];
