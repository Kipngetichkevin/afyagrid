<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['facility_id', 'name', 'code', 'description'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /** Network equipment that gives this area its connection. */
    public function servedBy(): BelongsToMany
    {
        return $this->belongsToMany(Device::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}