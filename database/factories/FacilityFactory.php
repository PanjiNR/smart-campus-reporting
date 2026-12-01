<?php

namespace Database\Factories;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    public function definition(): array
    {
        return [
            'category_id' => FacilityCategory::factory(),
            'location_id' => Location::factory(),
            'name' => fake()->randomElement(['AC', 'Lampu', 'Proyektor', 'Kursi', 'Pintu']),
            'is_active' => true,
        ];
    }
}
