<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Models\Priority;
use App\Models\Report;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    private const CACHE_TTL = 600;

    public function categories(): Collection
    {
        $rows = Cache::remember('master.categories.v2', self::CACHE_TTL, fn (): array => FacilityCategory::query()
            ->orderBy('name')
            ->get()
            ->map(fn (FacilityCategory $c) => $c->getAttributes())
            ->all());

        return FacilityCategory::hydrate($rows);
    }

    public function locations(): Collection
    {
        $rows = Cache::remember('master.locations.v2', self::CACHE_TTL, fn (): array => Location::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Location $l) => $l->getAttributes())
            ->all());

        return Location::hydrate($rows);
    }

    public function facilitiesWithLocation(): Collection
    {
        $locationsById = $this->locations()->keyBy('id');

        $rows = Cache::remember('master.facilities_with_location.v2', self::CACHE_TTL, fn (): array => Facility::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Facility $f) => $f->getAttributes())
            ->all());

        return Facility::hydrate($rows)->each(function (Facility $facility) use ($locationsById): void {
            $facility->setRelation('location', $locationsById->get($facility->location_id));
        });
    }

    public function activeFacilitiesForReport(): Collection
    {
        $categoriesById = $this->categories()->keyBy('id');
        $locationsById = $this->locations()->keyBy('id');

        return $this->facilitiesWithLocation()
            ->filter(fn (Facility $facility) => $facility->is_active && $locationsById->has($facility->location_id))
            ->each(function (Facility $facility) use ($categoriesById): void {
                $facility->setRelation('category', $categoriesById->get($facility->category_id));
            })
            ->sortBy(fn (Facility $facility) => ($facility->category?->name ?? '').' '.$facility->location?->name.' '.$facility->name)
            ->values();
    }

    public function priorities(): Collection
    {
        $rows = Cache::remember('master.priorities.v2', self::CACHE_TTL, fn (): array => Priority::query()
            ->orderBy('weight')
            ->get()
            ->map(fn (Priority $p) => $p->getAttributes())
            ->all());

        return Priority::hydrate($rows);
    }

    public function clearCache(): void
    {
        foreach ([
            'master.categories.v2',
            'master.locations.v2',
            'master.facilities_with_location.v2',
            'master.priorities.v2',
        ] as $key) {
            Cache::forget($key);
        }
    }

    public function createCategory(string $name): FacilityCategory
    {
        $category = FacilityCategory::create(['name' => $name]);
        $this->clearCache();

        return $category;
    }

    public function updateCategory(FacilityCategory $category, string $name): FacilityCategory
    {
        $category->update(['name' => $name]);
        $this->clearCache();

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
        $this->clearCache();
    }

    public function createLocation(string $name, string $building): Location
    {
        $location = Location::create(['name' => $name, 'building' => $building]);
        $this->clearCache();

        return $location;
    }

    public function updateLocation(Location $location, string $name, string $building): Location
    {
        $location->update(['name' => $name, 'building' => $building]);
        $this->clearCache();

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
        $this->clearCache();
    }

    public function createFacility(int $categoryId, int $locationId, string $name, bool $active = true): Facility
    {
        $facility = Facility::create([
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'name' => $name,
            'is_active' => $active,
        ]);
        $this->clearCache();

        return $facility;
    }

    public function updateFacility(Facility $facility, int $categoryId, int $locationId, string $name, bool $active): Facility
    {
        $facility->update([
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'name' => $name,
            'is_active' => $active,
        ]);
        $this->clearCache();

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
        $this->clearCache();
    }
}
