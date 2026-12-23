<?php

namespace App\Enums;

enum LabResultFlag: string
{
    case Normal = 'normal';
    case Abnormal = 'abnormal';
    case Critical = 'critical';
    case PendingVerification = 'pending_verification';
}
