<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\StoreFacilityRequest;
use App\Http\Requests\StoreLocationRequest;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Services\MasterDataService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function __construct(private readonly MasterDataService $master)
    {
    }

    public function index()
    {
        $categories = FacilityCategory::withCount('facilities')->orderBy('name')->get();
        $locations = Location::withCount('facilities')->orderBy('name')->get();
        $facilities = Facility::with(['category', 'location'])->orderBy('name')->paginate(20);

        return view('superadmin.master.index', compact('categories', 'locations', 'facilities'));
    }

    public function storeCategory(StoreCategoryRequest $request)
    {
        $this->master->createCategory($request->validated('name'));

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, FacilityCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('facility_categories', 'name')->ignore($category)],
        ]);

        $this->master->updateCategory($category, $data['name']);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(FacilityCategory $category)
    {
        $this->master->deleteCategory($category);

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    public function storeLocation(StoreLocationRequest $request)
    {
        $this->master->createLocation($request->validated('name'), $request->validated('building'));

        return back()->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function updateLocation(Request $request, Location $location)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('locations', 'name')->ignore($location)],
            'building' => ['required', 'string', 'max:120'],
        ]);

        $this->master->updateLocation($location, $data['name'], $data['building']);

        return back()->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroyLocation(Location $location)
    {
        $this->master->deleteLocation($location);

        return back()->with('success', 'Lokasi berhasil dihapus.');
    }

    public function storeFacility(StoreFacilityRequest $request)
    {
        $this->master->createFacility(
            (int) $request->validated('category_id'),
            (int) $request->validated('location_id'),
            $request->validated('name'),
            (bool) ($request->validated('is_active') ?? true),
        );

        return back()->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function updateFacility(Request $request, Facility $facility)
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:facility_categories,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('facilities', 'name')
                    ->where(fn ($query) => $query->where('location_id', $request->integer('location_id')))
                    ->ignore($facility),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->master->updateFacility(
            $facility,
            (int) $data['category_id'],
            (int) $data['location_id'],
            $data['name'],
            (bool) ($data['is_active'] ?? false),
        );

        return back()->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroyFacility(Facility $facility)
    {
        $this->master->deleteFacility($facility);

        return back()->with('success', 'Fasilitas berhasil dihapus.');
    }
}
