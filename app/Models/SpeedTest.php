<?php

namespace App\Models;

use App\Traits\BelongsToFacility;
use Illuminate\Database\Eloquent\Model;

class SpeedTest extends Model
{
    use BelongsToFacility;

    public $timestamps = false;

    protected $fillable = ['facility_id', 'download_mbps', 'upload_mbps', 'tested_at'];

    protected $casts = ['download_mbps' => 'float', 'upload_mbps' => 'float', 'tested_at' => 'datetime'];
}
