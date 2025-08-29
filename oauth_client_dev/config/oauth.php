<?php

return [
    'sso_server' => [
        'base_url' => env('SSO_SERVER_URL', 'http://localhost:8000'),
        'client_id' => env('SSO_CLIENT_ID'),
        'client_secret' => env('SSO_CLIENT_SECRET'),
        'redirect_uri' => env('APP_URL', 'http://localhost:8001') . '/auth/callback',
        'scopes' => '',
    ],
];