<?php

namespace App\Domain\Scheduling\Enums;

enum ScheduleExceptionType: string
{
    case TimeOff = 'time_off';
    case ClinicClosed = 'clinic_closed';
    case EmergencyBuffer = 'emergency_buffer';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::TimeOff => 'Assenza / Ferie',
            self::ClinicClosed => 'Chiusura Sede',
            self::EmergencyBuffer => 'Slot Urgenze',
            self::Blocked => 'Blocco Operativo',
        };
    }
}
