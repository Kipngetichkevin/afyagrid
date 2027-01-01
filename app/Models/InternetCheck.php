<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;

class InternetCheck extends Model
{
    use BelongsToFacility;

    public $timestamps = false;

    protected $fillable = ['facility_id', 'status', 'latency_ms', 'packet_loss', 'gateway_online', 'dns_working', 'checked_at'];

    protected $casts = ['gateway_online' => 'boolean', 'dns_working' => 'boolean', 'checked_at' => 'datetime'];
}
