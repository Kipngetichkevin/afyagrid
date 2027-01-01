<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use BelongsToFacility;

    protected $fillable = [
        'facility_id',
        'device_code',
        'name',
        'type',
        'ip_address',
        'mac_address',
        'department_id',
        'parent_id',
        'location',
        'status',
        'is_monitored',
        'last_checked_at',
        'last_seen_at',
        'notes',
    ];

    protected $casts = [
        'is_monitored'    => 'boolean',
        'last_checked_at' => 'datetime',
        'last_seen_at'    => 'datetime',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** The device this one gets its connection from. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Hospital areas that lose their connection when this device fails. */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(DeviceCheck::class);
    }

    /** The last 24 checks, newest first. */
    public function recentChecks(): HasMany
    {
        return $this->checks()->latest('checked_at')->limit(24);
    }

    public static function nextDeviceCode(int $facilityId): string
    {
        $facility = Facility::find($facilityId);
        $prefix   = $facility?->code ?? 'FAC';
        $next     = static::nextSequence($facilityId, 'device_code');

        return sprintf('%s-NET-%04d', $prefix, $next);
    }
}