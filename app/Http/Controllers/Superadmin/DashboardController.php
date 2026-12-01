<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\FacilityCategory;
use App\Models\Location;
use App\Services\StatisticsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StatisticsService $statistics)
    {
        $from = $request->date('from');
        $to = $request->date('to');
        $categoryId = $request->integer('category_id') ?: null;
        $locationId = $request->integer('location_id') ?: null;

        $stats = $statistics->summary($from, $to, $categoryId, $locationId);

        $categories = FacilityCategory::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        $charts = [
            'months' => $stats['per_month'],
            'categories' => $stats['per_category']->take(7)->values(),
            'locations' => $stats['per_location']->take(7)->values(),
            'statuses' => collect($stats['status_counts'])->map(fn ($total, $status) => [
                'label' => \App\Enums\StatusLaporan::from($status)->label(),
                'total' => $total,
            ])->values(),
        ];

        return view('superadmin.dashboard', compact('stats', 'charts', 'categories', 'locations', 'from', 'to', 'categoryId', 'locationId'));
    }
}
