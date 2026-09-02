<?php

return [
    'default_provider' => env('WHATSAPP_PROVIDER', 'meta_cloud'),

    'meta' => [
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
    ],
];
