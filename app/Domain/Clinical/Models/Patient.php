<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Scheduling\Models\Appointment;
use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $clinic_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $photo_path
 * @property string|null $id_document_path
 * @property CarbonInterface|null $birth_date
 * @property string|null $fiscal_code
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $portal_password
 * @property bool $portal_enabled
 * @property CarbonInterface|null $portal_last_login_at
 * @property string|null $address
 * @property int|null $preferred_doctor_id
 * @property bool $whatsapp_opt_in
 * @property CarbonInterface|null $privacy_accepted_at
 * @property bool $sts_opposition
 * @property string|null $billing_sdi_pec
 * @property int $no_show_count
 * @property string|null $notes
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read string $full_name
 * @property-read User|null $preferredDoctor
 * @property-read Collection<int, Appointment> $appointments
 * @property-read Collection<int, PatientMedicalAlert> $medicalAlerts
 * @property-read Collection<int, PatientMedicalAlert> $activeMedicalAlerts
 * @property-read Collection<int, AnamnesisSubmission> $anamnesisSubmissions
 * @property-read Collection<int, OdontogramEntry> $odontogramEntries
 * @property-read Collection<int, ClinicalNote> $clinicalNotes
 * @property-read Collection<int, TreatmentPlan> $treatmentPlans
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, PatientAttachment> $attachments
 */
#[Fillable([
    'clinic_id',
    'first_name',
    'last_name',
    'photo_path',
    'id_document_path',
    'birth_date',
    'fiscal_code',
    'phone',
    'email',
    'portal_password',
    'portal_enabled',
    'portal_last_login_at',
    'address',
    'preferred_doctor_id',
    'whatsapp_opt_in',
    'privacy_accepted_at',
    'sts_opposition',
    'billing_sdi_pec',
    'no_show_count',
    'notes',
])]
#[Hidden(['portal_password'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BelongsToClinic, HasFactory, SoftDeletes;

    protected static function newFactory(): PatientFactory
    {
        return PatientFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'portal_password' => 'hashed',
            'portal_enabled' => 'boolean',
            'portal_last_login_at' => 'datetime',
            'whatsapp_opt_in' => 'boolean',
            'privacy_accepted_at' => 'datetime',
            'sts_opposition' => 'boolean',
            'no_show_count' => 'integer',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function photoUrl(): ?string
    {
        if (! is_string($this->photo_path) || $this->photo_path === '') {
            return null;
        }

        return route('clinical.patients.media', [
            'patient' => $this->id,
            'type' => 'photo',
            'v' => $this->updated_at?->getTimestamp() ?? 1,
        ], false);
    }

    public function idDocumentUrl(): ?string
    {
        if (! is_string($this->id_document_path) || $this->id_document_path === '') {
            return null;
        }

        return route('clinical.patients.media', [
            'patient' => $this->id,
            'type' => 'id_document',
            'v' => $this->updated_at?->getTimestamp() ?? 1,
        ], false);
    }

    public function idDocumentIsPdf(): bool
    {
        return is_string($this->id_document_path)
            && str_ends_with(strtolower($this->id_document_path), '.pdf');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preferredDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preferred_doctor_id');
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<PatientMedicalAlert, $this>
     */
    public function medicalAlerts(): HasMany
    {
        return $this->hasMany(PatientMedicalAlert::class);
    }

    /**
     * @return HasMany<PatientMedicalAlert, $this>
     */
    public function activeMedicalAlerts(): HasMany
    {
        return $this->hasMany(PatientMedicalAlert::class)->where('is_active', true);
    }

    /**
     * @return HasMany<AnamnesisSubmission, $this>
     */
    public function anamnesisSubmissions(): HasMany
    {
        return $this->hasMany(AnamnesisSubmission::class);
    }

    /**
     * @return HasMany<OdontogramEntry, $this>
     */
    public function odontogramEntries(): HasMany
    {
        return $this->hasMany(OdontogramEntry::class);
    }

    /**
     * @return HasMany<ClinicalNote, $this>
     */
    public function clinicalNotes(): HasMany
    {
        return $this->hasMany(ClinicalNote::class);
    }

    /**
     * @return HasMany<TreatmentPlan, $this>
     */
    public function treatmentPlans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<PatientAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(PatientAttachment::class);
    }
}
