<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;

class NetworkSetting extends Model
{
    use BelongsToFacility;

    protected $fillable = ['facility_id', 'provider', 'subnet', 'gateway', 'is_enabled', 'scan_requested_at', 'scan_started_at', 'last_scanned_at'];

    protected $casts = ['is_enabled' => 'boolean', 'scan_requested_at' => 'datetime', 'scan_started_at' => 'datetime', 'last_scanned_at' => 'datetime'];
}
