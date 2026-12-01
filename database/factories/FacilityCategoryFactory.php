<?php

namespace Database\Factories;

use App\Models\FacilityCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FacilityCategory>
 */
class FacilityCategoryFactory extends Factory
{
    protected $model = FacilityCategory::class;

    public function definition(): array
    {
        return [
            'name' => 'Kategori '.Str::title(fake()->unique()->word()),
        ];
    }
}
