<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'ticket_no' => 'LPR-'.now()->format('Y').'-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'reporter_id' => User::factory(),
            'facility_id' => Facility::factory(),
            'location_detail' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'photo_path' => 'demo/placeholder.png',
            'photo_sha256' => hash('sha256', fake()->uuid()),
            'status' => 'pending',
            'idempotency_key' => fake()->uuid(),
            'ai_check_status' => 'selesai',
            'ai_retry_count' => 0,
            'needs_review' => false,
        ];
    }
}
