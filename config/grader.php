<?php

$isLocal = env('APP_ENV', 'production') === 'local';

return [
    'binary' => env('GRADER_BINARY', $isLocal ? base_path('grader/bin/grade') : '/opt/grader/bin/grade'),
    'data_dir' => env('GRADER_DATA_DIR', $isLocal ? storage_path('app/grader') : '/srv/grader'),
    'sudo_user' => env('GRADER_SUDO_USER', 'grader'),
    'use_sudo' => (bool) env('GRADER_USE_SUDO', ! $isLocal),
    'db' => [
        'connection' => env('GRADER_DB_CONNECTION', 'mysql'),
        'host' => env('GRADER_DB_HOST', '127.0.0.1'),
        'port' => env('GRADER_DB_PORT', '3306'),
        'database' => env('GRADER_DB_DATABASE', 'grading_db'),
        'prefix' => env('GRADER_DB_PREFIX', 'grading_run'),
        'randomize' => (bool) env('GRADER_DB_RANDOMIZE', true),
        'username' => env('GRADER_DB_USERNAME', $isLocal ? 'root' : 'grader'),
        'password' => env('GRADER_DB_PASSWORD', ''),
    ],
    'process_timeout' => (int) env('GRADER_PROCESS_TIMEOUT', 1260),
    'job_timeout' => (int) env('GRADER_JOB_TIMEOUT', 1320),
    'worker_heartbeat_seconds' => 15,
    'worker_online_threshold_seconds' => 60,
];
