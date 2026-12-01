<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Report;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public function createCategory(string $name): FacilityCategory
    {
        return FacilityCategory::create(['name' => $name]);
    }

    public function updateCategory(FacilityCategory $category, string $name): FacilityCategory
    {
        $category->update(['name' => $name]);

        return $category;
    }

    public function deleteCategory(FacilityCategory $category): void
    {
        if ($category->facilities()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori masih dipakai fasilitas. Hapus atau pindahkan fasilitas terlebih dahulu.',
            ]);
        }

        $category->delete();
    }

    public function createLocation(string $name, string $building): Location
    {
        return Location::create(['name' => $name, 'building' => $building]);
    }

    public function updateLocation(Location $location, string $name, string $building): Location
    {
        $location->update(['name' => $name, 'building' => $building]);

        return $location;
    }

    public function deleteLocation(Location $location): void
    {
        if ($location->facilities()->exists()) {
            throw ValidationException::withMessages([
                'location' => 'Lokasi masih dipakai fasilitas. Nonaktifkan fasilitas terlebih dahulu.',
            ]);
        }

        $location->delete();
    }

    public function createFacility(int $categoryId, int $locationId, string $name, bool $active = true): Facility
    {
        return Facility::create([
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    public function updateFacility(Facility $facility, int $categoryId, int $locationId, string $name, bool $active): Facility
    {
        $facility->update([
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'name' => $name,
            'is_active' => $active,
        ]);

        return $facility;
    }

    public function deleteFacility(Facility $facility): void
    {
        $activeReports = Report::query()
            ->where('facility_id', $facility->id)
            ->active()
            ->count();

        if ($activeReports > 0) {
            throw ValidationException::withMessages([
                'facility' => "Fasilitas masih dipakai {$activeReports} laporan aktif. Gunakan nonaktifkan (is_active = false).",
            ]);
        }

        if ($facility->reports()->exists()) {
            throw ValidationException::withMessages([
                'facility' => 'Fasilitas memiliki riwayat laporan. Nonaktifkan saja agar riwayat tetap utuh.',
            ]);
        }

        $facility->delete();
    }
}
