<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => true],
        'schedule-d-imports' => [
            'driver' => 'local',
            'root' => storage_path('app/private/schedule-d-imports'),
            'visibility' => 'private',
            'throw' => true,
            'serve' => false,
        ],
    ],
    'links' => [],
];
