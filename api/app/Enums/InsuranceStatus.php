<?php

namespace App\Enums;

enum InsuranceStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case PendingClaim = 'pending_claim';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case PartiallyCovered = 'partially_covered';
}
