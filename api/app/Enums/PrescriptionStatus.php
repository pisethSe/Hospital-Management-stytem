<?php

namespace App\Enums;

enum PrescriptionStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Dispensing = 'dispensing';
    case Dispensed = 'dispensed';
    case Cancelled = 'cancelled';
}
