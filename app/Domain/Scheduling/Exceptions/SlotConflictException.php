<?php

namespace App\Domain\Scheduling\Exceptions;

use RuntimeException;

final class SlotConflictException extends RuntimeException
{
    public static function doctorBusy(): self
    {
        return new self('Il dottore selezionato ha già un appuntamento in questa fascia oraria.');
    }

    public static function chairBusy(): self
    {
        return new self('La poltrona selezionata è già occupata in questa fascia oraria.');
    }

    public static function resourceMismatch(): self
    {
        return new self('Le risorse selezionate non appartengono alla sede attiva.');
    }
}
