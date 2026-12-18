<?php

namespace App\Domain\Tenancy\Concerns;

use App\Domain\Tenancy\ClinicContext;
use App\Domain\Tenancy\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Automatically scopes Eloquent queries and creations to the active ClinicContext.
 *
 * @mixin Model
 */
trait BelongsToClinic
{
    public static function bootBelongsToClinic(): void
    {
        static::addGlobalScope('clinic', function (Builder $builder): void {
            /** @var ClinicContext $context */
            $context = app(ClinicContext::class);

            if ($context->hasClinic()) {
                $builder->where($builder->qualifyColumn('clinic_id'), $context->id());
            }
        });

        static::creating(function (Model $model): void {
            /** @var ClinicContext $context */
            $context = app(ClinicContext::class);

            if ($model->getAttribute('clinic_id') === null && $context->hasClinic()) {
                $model->setAttribute('clinic_id', $context->id());
            }
        });
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForClinic(Builder $query, Clinic|int $clinic): Builder
    {
        $clinicId = $clinic instanceof Clinic ? $clinic->id : $clinic;

        return $query->withoutGlobalScope('clinic')
            ->where($query->qualifyColumn('clinic_id'), $clinicId);
    }
}
