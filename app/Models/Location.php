<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $fillable = ['name', 'building'];

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class, 'location_id');
    }
}
