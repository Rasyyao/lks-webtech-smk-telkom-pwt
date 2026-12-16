<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Graded = 'graded';
    case Rejected = 'rejected';
    case SystemError = 'system_error';
}
