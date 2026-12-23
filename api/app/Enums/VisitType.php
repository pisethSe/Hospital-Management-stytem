<?php

namespace App\Enums;

enum VisitType: string
{
    case OPD = 'opd';
    case IPD = 'ipd';
    case Emergency = 'emergency';
    case FollowUp = 'follow_up';
}
