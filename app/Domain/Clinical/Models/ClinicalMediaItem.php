<?php

namespace App\Domain\Clinical\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $uploaded_by
 * @property string $media_type
 * @property string|null $pair_label
 * @property string $title
 * @property string $file_path
 * @property string $mime_type
 * @property array<int, array{id: string, x: float, y: float, label: string, color: string}>|null $annotations
 * @property CarbonInterface $taken_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Patient $patient
 * @property-read User|null $uploader
 */
#[Fillable([
    'clinic_id',
    'patient_id',
    'uploaded_by',
    'media_type',
    'pair_label',
    'title',
    'file_path',
    'mime_type',
    'annotations',
    'taken_at',
])]
class ClinicalMediaItem extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'annotations' => 'array',
            'taken_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
