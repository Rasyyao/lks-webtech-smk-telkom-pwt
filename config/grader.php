<?php

return [
    'binary' => env('GRADER_BINARY', '/opt/grader/bin/grade'),
    'data_dir' => env('GRADER_DATA_DIR', '/srv/grader'),
    'sudo_user' => env('GRADER_SUDO_USER', 'grader'),
    'process_timeout' => (int) env('GRADER_PROCESS_TIMEOUT', 1260),
    'job_timeout' => (int) env('GRADER_JOB_TIMEOUT', 1320),
    'worker_heartbeat_seconds' => 15,
    'worker_online_threshold_seconds' => 60,
];
