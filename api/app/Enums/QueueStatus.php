<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';
    case InService = 'in_service';
    case Done = 'done';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';
}
