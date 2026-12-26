<?php

namespace App\Domain\Messaging\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Lab\Models\LabOrder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Messaggio cifrato GDPR Art. 9 per chat interna Studio <-> Laboratorio & Studio <-> Paziente.
 *
 * @property int $id
 * @property int $clinic_id
 * @property string $thread_type
 * @property int|null $lab_order_id
 * @property int|null $patient_id
 * @property string $sender_type
 * @property int|null $sender_user_id
 * @property string $sender_name
 * @property string $body
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property CarbonInterface|null $read_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read LabOrder|null $labOrder
 * @property-read Patient|null $patient
 * @property-read User|null $senderUser
 */
#[Fillable([
    'clinic_id',
    'thread_type',
    'lab_order_id',
    'patient_id',
    'sender_type',
    'sender_user_id',
    'sender_name',
    'body',
    'attachment_path',
    'attachment_name',
    'read_at',
])]
class SecureMessage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LabOrder, $this>
     */
    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withoutGlobalScope('clinic');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
