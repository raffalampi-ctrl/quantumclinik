<?php

namespace App\Domain\Finance\Contracts;

use App\Domain\Finance\Models\BankTransaction;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Support\Collection;

interface BankFeedProviderInterface
{
    public function name(): string;

    /**
     * Sincronizza i movimenti bancari in entrata (Open Banking PSD2 AIS: Fabrick / Tink).
     *
     * @return Collection<int, BankTransaction>
     */
    public function syncInboundTransactions(Clinic $clinic): Collection;
}
