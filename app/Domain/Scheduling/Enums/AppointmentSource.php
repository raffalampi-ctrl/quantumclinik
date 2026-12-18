<?php

namespace App\Domain\Scheduling\Enums;

enum AppointmentSource: string
{
    case Manual = 'manual';
    case VoiceAi = 'voice_ai';
    case Waitlist = 'waitlist';
    case Portal = 'portal';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Segreteria',
            self::VoiceAi => 'Assistente Vocale AI',
            self::Waitlist => 'Lista d\'attesa',
            self::Portal => 'Portale Paziente',
        };
    }
}
