<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRequest extends Model
{
    use BelongsToFacility;

    protected $fillable = [
        'facility_id',
        'request_number',
        'title',
        'description',
        'department_id',
        'reported_by_id',
        'assigned_to_id',
        'category',
        'priority',
        'status',
        'cost',
        'scheduled_for',
        'resolution_notes',
        'completed_at',
    ];

    protected $casts = [
        'cost'         => 'decimal:2',
        'scheduled_for' => 'date',
        'completed_at' => 'datetime',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public static function nextRequestNumber(int $facilityId): string
    {
        $facility = Facility::find($facilityId);
        $prefix   = $facility?->code ?? 'FAC';
        $next     = static::nextSequence($facilityId, 'request_number');

        return sprintf('%s-MNT-%04d', $prefix, $next);
    }
}