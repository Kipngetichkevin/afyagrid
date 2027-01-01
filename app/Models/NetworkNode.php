<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;

class NetworkNode extends Model
{
    use BelongsToFacility;

    public $timestamps = false;

    protected $fillable = ['facility_id', 'ip_address', 'mac_address', 'hostname', 'is_online', 'is_known', 'latency_ms', 'first_seen_at', 'last_seen_at'];

    protected $casts = ['is_online' => 'boolean', 'is_known' => 'boolean', 'first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
}
