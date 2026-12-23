<?php

namespace App\Enums;

enum PatientStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Admitted = 'admitted';
    case Discharged = 'discharged';
    case Emergency = 'emergency';
    case Deceased = 'deceased';
}
