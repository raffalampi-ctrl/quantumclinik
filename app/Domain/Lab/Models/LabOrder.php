<?php

namespace App\Domain\Lab\Models;

use App\Domain\Clinical\Models\Patient;
use App\Domain\Finance\Models\QuantumInvoice;
use App\Domain\Tenancy\Models\Clinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $lab_clinic_id
 * @property string $lab_name
 * @property int $patient_id
 * @property int|null $doctor_id
 * @property string $order_code
 * @property string $work_type
 * @property string|null $teeth_fdi
 * @property string|null $shade_vita
 * @property string|null $material
 * @property string $status
 * @property CarbonInterface|null $try_in_date
 * @property CarbonInterface|null $due_date
 * @property int $price_cents
 * @property string|null $notes
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property string|null $mdr_udi_lot
 * @property CarbonInterface|null $mdr_conformity_issued_at
 * @property int|null $quantum_invoice_id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Clinic $clinic
 * @property-read Clinic|null $labClinic
 * @property-read Patient $patient
 * @property-read User|null $doctor
 * @property-read QuantumInvoice|null $quantumInvoice
 */
#[Fillable([
    'clinic_id',
    'lab_clinic_id',
    'lab_name',
    'patient_id',
    'doctor_id',
    'order_code',
    'work_type',
    'teeth_fdi',
    'shade_vita',
    'material',
    'status',
    'try_in_date',
    'due_date',
    'price_cents',
    'notes',
    'attachment_path',
    'attachment_name',
    'mdr_udi_lot',
    'mdr_conformity_issued_at',
    'quantum_invoice_id',
])]
class LabOrder extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'try_in_date' => 'date',
            'due_date' => 'date',
            'price_cents' => 'integer',
            'mdr_conformity_issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function labClinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class, 'lab_clinic_id');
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
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * @return BelongsTo<QuantumInvoice, $this>
     */
    public function quantumInvoice(): BelongsTo
    {
        return $this->belongsTo(QuantumInvoice::class)->withoutGlobalScope('clinic');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'requested' => 'Prescrizione Inviata',
            'received' => 'Ricevuta dal Lab',
            'cad_cam' => 'Fresatura CAD/CAM',
            'ceramic' => 'Ceramizzazione',
            'quality_check' => 'Controllo Qualità MDR',
            'shipped' => 'In Consegna',
            'delivered' => 'Consegnata in Studio',
            default => ucfirst($this->status),
        };
    }
}
