<?php

namespace App\Enums;

enum StageStatus: string
{
    case Running = 'running';
    case Passed = 'passed';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
