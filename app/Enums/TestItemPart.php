<?php

namespace App\Enums;

enum TestItemPart: string
{
    case Backend = 'backend';
    case Frontend = 'frontend';
    case Connection = 'connection';
}
