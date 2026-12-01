<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Priority extends Model
{
    protected $fillable = ['name', 'weight'];

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'priority_id');
    }
}
