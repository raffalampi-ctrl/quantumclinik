<?php

namespace App\Domain\Scheduling\Enums;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case WaitingRoom = 'waiting_room';
    case InChair = 'in_chair';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Prenotato',
            self::Confirmed => 'Confermato',
            self::WaitingRoom => 'In sala d\'attesa',
            self::InChair => 'In poltrona',
            self::Completed => 'Completato',
            self::NoShow => 'Assente (No-show)',
            self::Cancelled => 'Cancellato',
        };
    }

    public function occupiesSlot(): bool
    {
        return match ($this) {
            self::Cancelled, self::NoShow => false,
            default => true,
        };
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Scheduled->value,
            self::Confirmed->value,
            self::WaitingRoom->value,
            self::InChair->value,
            self::Completed->value,
        ];
    }
}
