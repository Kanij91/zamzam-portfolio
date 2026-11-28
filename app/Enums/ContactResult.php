<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactResult: string
{
    case Stored = 'stored';
    case Discarded = 'discarded';
}
