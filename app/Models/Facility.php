<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'location_id',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FacilityCategory::class, 'category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'facility_id');
    }

    public function fullLabel(): string
    {
        $location = $this->location?->name ?? '-';
        $building = $this->location?->building;

        return $building
            ? "{$this->name} - {$location} ({$building})"
            : "{$this->name} - {$location}";
    }

    public function shortLabel(): string
    {
        return $this->location
            ? "{$this->name} - {$this->location->name}"
            : $this->name;
    }
}
