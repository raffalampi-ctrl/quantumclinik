<?php

namespace App\Domain\Finance\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $clinic_id
 * @property string $direction
 * @property string $document_type
 * @property string|null $external_invoice_id
 * @property string $invoice_number
 * @property string $counterparty_name
 * @property string|null $counterparty_vat
 * @property CarbonInterface $issue_date
 * @property CarbonInterface|null $due_date
 * @property int $net_cents
 * @property int $vat_cents
 * @property int $gross_cents
 * @property string $sdi_status
 * @property bool $is_paid
 * @property CarbonInterface|null $paid_at
 * @property string|null $source_type
 * @property int|null $source_id
 * @property CarbonInterface|null $synced_at
 * @property array<string, mixed>|null $raw_payload
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'clinic_id',
    'direction',
    'document_type',
    'external_invoice_id',
    'invoice_number',
    'counterparty_name',
    'counterparty_vat',
    'issue_date',
    'due_date',
    'net_cents',
    'vat_cents',
    'gross_cents',
    'sdi_status',
    'is_paid',
    'paid_at',
    'source_type',
    'source_id',
    'synced_at',
    'raw_payload',
])]
class QuantumInvoice extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'net_cents' => 'integer',
            'vat_cents' => 'integer',
            'gross_cents' => 'integer',
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
            'synced_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function sdiStatusLabel(): string
    {
        return match ($this->sdi_status) {
            'delivered' => 'Consegnata SdI (RC)',
            'sent_to_sdi' => 'Inviata a SdI',
            'accepted' => 'Accettata',
            'not_applicable_b2c_health' => 'Prima Nota B2C Sanitaria (Esente Art. 10)',
            'recorded_passive' => 'Contabilizzata Acquisti (Conto 4101)',
            default => 'Sincronizzata FatturaQuantum',
        };
    }
}
