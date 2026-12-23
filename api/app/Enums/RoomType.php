<?php

namespace App\Enums;

enum RoomType: string
{
    case GeneralWard = 'general_ward';
    case PrivateRoom = 'private_room';
    case ICU = 'icu';
    case EmergencyRoom = 'emergency_room';
    case MaternityRoom = 'maternity_room';
    case PediatricRoom = 'pediatric_room';
    case OperatingRoom = 'operating_room';
}
