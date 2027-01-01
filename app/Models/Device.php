<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function checks(): HasMany
    {
        return $this->hasMany(DeviceCheck::class);
    }

    public static function nextDeviceCode(int $facilityId): string
    {
        $facility = Facility::find($facilityId);
        $prefix   = $facility?->code ?? 'FAC';
        $next     = static::nextSequence($facilityId, 'device_code');

        return sprintf('%s-NET-%04d', $prefix, $next);
    }
}