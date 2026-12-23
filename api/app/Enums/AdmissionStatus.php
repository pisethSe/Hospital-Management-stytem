<?php

namespace App\Enums;

enum AdmissionStatus: string
{
    case PendingAdmission = 'pending_admission';
    case Admitted = 'admitted';
    case UnderTreatment = 'under_treatment';
    case ReadyForDischarge = 'ready_for_discharge';
    case Discharged = 'discharged';
    case Cancelled = 'cancelled';
}
