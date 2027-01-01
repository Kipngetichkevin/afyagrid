<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    use BelongsToFacility;

    protected $fillable = [
        'facility_id',
        'asset_code',
        'name',
        'category',
        'brand',
        'model',
        'serial_number',
        'department_id',
        'assigned_to_id',
        'status',
        'condition',
        'purchased_at',
        'warranty_expires_at',
        'purchase_cost',
        'notes',
    ];

    protected $casts = [
        'purchased_at'        => 'date',
        'warranty_expires_at' => 'date',
        'purchase_cost'       => 'decimal:2',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public static function nextAssetCode(int $facilityId): string
    {
        $facility = Facility::find($facilityId);
        $prefix   = $facility?->code ?? 'FAC';
        $next     = static::nextSequence($facilityId, 'asset_code');

        return sprintf('%s-AST-%04d', $prefix, $next);
    }
}