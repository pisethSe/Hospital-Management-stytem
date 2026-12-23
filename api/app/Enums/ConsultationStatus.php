<?php

namespace App\Enums;

enum ConsultationStatus: string
{
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Referred = 'referred';
    case Admitted = 'admitted';
}
