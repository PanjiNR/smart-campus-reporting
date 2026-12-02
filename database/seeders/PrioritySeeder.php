<?php

namespace Database\Seeders;

use App\Models\Priority;
use Illuminate\Database\Seeder;

class PrioritySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Rendah', 'weight' => 1],
            ['name' => 'Sedang', 'weight' => 2],
            ['name' => 'Tinggi', 'weight' => 3],
            ['name' => 'Darurat', 'weight' => 4],
        ];

        foreach ($items as $item) {
            Priority::firstOrCreate(['name' => $item['name']], ['weight' => $item['weight']]);
        }
    }
}
