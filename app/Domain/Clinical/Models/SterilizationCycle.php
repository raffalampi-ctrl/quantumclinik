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
 * @property string $autoclave_name
 * @property string $cycle_number
 * @property string $program_name
 * @property float $temperature_c
 * @property float $pressure_bar
 * @property int $duration_minutes
 * @property bool $chemical_indicator_passed
 * @property bool $biological_test_passed
 * @property string $barcode_label
 * @property string|null $notes
 * @property int|null $performed_by
 * @property CarbonInterface $executed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read User|null $performer
 */
#[Fillable([
    'clinic_id',
    'autoclave_name',
    'cycle_number',
    'program_name',
    'temperature_c',
    'pressure_bar',
    'duration_minutes',
    'chemical_indicator_passed',
    'biological_test_passed',
    'barcode_label',
    'notes',
    'performed_by',
    'executed_at',
])]
class SterilizationCycle extends Model
{
    use BelongsToClinic;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'temperature_c' => 'float',
            'pressure_bar' => 'float',
            'duration_minutes' => 'integer',
            'chemical_indicator_passed' => 'boolean',
            'biological_test_passed' => 'boolean',
            'executed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
