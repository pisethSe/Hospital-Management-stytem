<?php

namespace App\Enums;

enum LabOrderStatus: string
{
    case Requested = 'requested';
    case SampleCollected = 'sample_collected';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
}
