<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    use BelongsToFacility;

    protected $fillable = [
        'facility_id',
        'ticket_number',
        'title',
        'description',
        'department_id',
        'reported_by_id',
        'assigned_to_id',
        'category',
        'priority',
        'status',
        'resolution_notes',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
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

    public static function nextTicketNumber(int $facilityId): string
    {
        $next  = static::nextSequence($facilityId, 'ticket_number');

        return sprintf('ICT-%s-%04d', now()->format('Y'), $next);
    }
}