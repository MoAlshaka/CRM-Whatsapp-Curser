<?php

return [

    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'directory' => 'backups',
        'retention' => (int) env('BACKUP_RETENTION', 30),
        'stale_hours' => (int) env('BACKUP_STALE_HOURS', 26),
    ],

    'api_rate_limit' => (int) env('API_RATE_LIMIT', 60),

];
