<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToFacility
{
    protected static function bootBelongsToFacility(): void
    {
        static::addGlobalScope('facility', function (Builder $builder) {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();

            // Only platform admins may see every facility. A user with no facility sees nothing.
            if ($user->facility_id || ! $user->hasRole('platform_admin')) {
                $builder->where($builder->getModel()->getTable() . '.facility_id', $user->facility_id);
            }
        });

        static::creating(function ($model) {
            if (auth()->check() && auth()->user()->facility_id && ! $model->facility_id) {
                $model->facility_id = auth()->user()->facility_id;
            }
        });
    }

    /**
     * Next running number for a facility, based on the last record (not a count),
     * so numbers are never reused after a record is deleted.
     */
    protected static function nextSequence(int $facilityId, string $column): int
    {
        $last = static::withoutGlobalScopes()
            ->where('facility_id', $facilityId)
            ->latest('id')
            ->value($column);

        return $last ? ((int) substr(strrchr($last, '-'), 1)) + 1 : 1;
    }
}