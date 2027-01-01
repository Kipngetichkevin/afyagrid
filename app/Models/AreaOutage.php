<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A period when one hospital area had no connection. */
class AreaOutage extends Model
{
    use BelongsToFacility;

    public $timestamps = false;

    protected $fillable = ['facility_id', 'department_id', 'device_id', 'cause', 'started_at', 'ended_at'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function minutes(): int
    {
        return max(1, (int) round($this->started_at->diffInMinutes($this->ended_at ?? now())));
    }
}
