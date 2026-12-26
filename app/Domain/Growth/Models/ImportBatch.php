<?php

namespace App\Domain\Growth\Models;

use App\Domain\Tenancy\Concerns\BelongsToClinic;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $user_id
 * @property string $source_system
 * @property string $entity_type
 * @property string $file_name
 * @property int $rows_total
 * @property int $rows_imported
 * @property int $rows_skipped
 * @property string|null $summary_notes
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User|null $user
 */
#[Fillable([
    'clinic_id',
    'user_id',
    'source_system',
    'entity_type',
    'file_name',
    'rows_total',
    'rows_imported',
    'rows_skipped',
    'summary_notes',
])]
class ImportBatch extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rows_total' => 'integer',
            'rows_imported' => 'integer',
            'rows_skipped' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
