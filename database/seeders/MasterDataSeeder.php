<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            'Pendingin Ruangan',
            'Elektronik',
            'Furnitur',
            'Penerangan',
            'Sanitasi',
        ])->mapWithKeys(fn ($name) => [
            $name => FacilityCategory::firstOrCreate(['name' => $name]),
        ]);

        $locations = collect([
            ['name' => 'Ruang 2.3', 'building' => 'Gedung A'],
            ['name' => 'Ruang 3.2', 'building' => 'Gedung A'],
            ['name' => 'Ruang 4.1', 'building' => 'Gedung B'],
            ['name' => 'Lab Komputer 1', 'building' => 'Gedung B'],
            ['name' => 'Aula Serbaguna', 'building' => 'Gedung C'],
            ['name' => 'Perpustakaan', 'building' => 'Gedung C'],
        ])->mapWithKeys(fn ($item) => [
            $item['name'] => Location::firstOrCreate(['name' => $item['name']], ['building' => $item['building']]),
        ]);

        $facilityMap = [
            'Ruang 2.3' => [
                ['Pendingin Ruangan', 'AC'],
                ['Elektronik', 'Proyektor'],
                ['Furnitur', 'Kursi Kuliah'],
                ['Penerangan', 'Lampu TL'],
                ['Furnitur', 'Pintu Ruang'],
            ],
            'Ruang 3.2' => [
                ['Pendingin Ruangan', 'AC'],
                ['Elektronik', 'Proyektor'],
                ['Furnitur', 'Meja Dosen'],
                ['Penerangan', 'Lampu TL'],
                ['Elektronik', 'Colokan Listrik'],
            ],
            'Ruang 4.1' => [
                ['Pendingin Ruangan', 'AC'],
                ['Elektronik', 'Proyektor'],
                ['Furnitur', 'Kursi Kuliah'],
                ['Penerangan', 'Lampu TL'],
                ['Furnitur', 'Papan Tulis'],
            ],
            'Lab Komputer 1' => [
                ['Pendingin Ruangan', 'AC'],
                ['Elektronik', 'Komputer Praktikum'],
                ['Elektronik', 'Proyektor'],
                ['Penerangan', 'Lampu TL'],
                ['Elektronik', 'Switch Jaringan'],
            ],
            'Aula Serbaguna' => [
                ['Pendingin Ruangan', 'AC'],
                ['Elektronik', 'Sound System'],
                ['Furnitur', 'Kursi Lipat'],
                ['Penerangan', 'Lampu Sorot'],
                ['Sanitasi', 'Kran Air'],
            ],
            'Perpustakaan' => [
                ['Pendingin Ruangan', 'AC'],
                ['Furnitur', 'Rak Buku'],
                ['Penerangan', 'Lampu TL'],
                ['Elektronik', 'Komputer Katalog'],
                ['Sanitasi', 'Wastafel'],
            ],
        ];

        foreach ($facilityMap as $locationName => $items) {
            $location = $locations[$locationName];

            foreach ($items as [$categoryName, $facilityName]) {
                Facility::firstOrCreate(
                    ['location_id' => $location->id, 'name' => $facilityName],
                    ['category_id' => $categories[$categoryName]->id, 'is_active' => true],
                );
            }
        }
    }
}
