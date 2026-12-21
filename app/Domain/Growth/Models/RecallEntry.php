<?php

namespace App\Domain\Growth\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property string $reason
 * @property string $channel
 * @property string $status
 * @property string $message_preview
 * @property CarbonInterface|null $sent_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'reason',
    'channel',
    'status',
    'message_preview',
    'sent_at',
])]
class RecallEntry extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'hygiene_6m' => 'Richiamo Igiene 6 Mesi',
            'pending_quote' => 'Preventivo in Sospeso',
            'ortho_check' => 'Controllo Ortodontico',
            default => ucfirst($this->reason),
        };
    }
}
