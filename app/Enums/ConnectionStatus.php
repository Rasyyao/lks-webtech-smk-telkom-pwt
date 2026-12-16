<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case Passed = 'passed';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
