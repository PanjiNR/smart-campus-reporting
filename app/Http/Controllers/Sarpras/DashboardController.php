<?php

namespace App\Http\Controllers\Sarpras;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $base = Report::query();

        $pending = (clone $base)->where('status', StatusLaporan::Pending)->count();
        $processing = (clone $base)->where('status', StatusLaporan::Diproses)->count();
        $needsReview = (clone $base)->where('status', StatusLaporan::Pending)->where('needs_review', true)->count();
        $unassigned = (clone $base)->where('status', StatusLaporan::Pending)->whereNull('priority_id')->count();
        $completedThisMonth = (clone $base)
            ->whereIn('status', [StatusLaporan::Selesai, StatusLaporan::Closed])
            ->where('completed_at', '>=', now()->startOfMonth())
            ->count();

        $latest = (clone $base)
            ->with(['facility.location', 'facility.category', 'reporter', 'priority'])
            ->latest()
            ->limit(6)
            ->get();

        $reviewPreview = (clone $base)
            ->where('status', StatusLaporan::Pending)
            ->where('needs_review', true)
            ->with(['facility.location', 'suspectedParent', 'reporter'])
            ->latest()
            ->limit(4)
            ->get();

        $priorityCounts = (clone $base)
            ->whereIn('status', [StatusLaporan::Pending, StatusLaporan::Diproses])
            ->with('priority')
            ->get()
            ->groupBy(fn ($report) => $report->priority?->name ?? 'Belum ditetapkan')
            ->map->count();

        return view('sarpras.dashboard', compact(
            'pending',
            'processing',
            'needsReview',
            'unassigned',
            'completedThisMonth',
            'latest',
            'reviewPreview',
            'priorityCounts',
        ));
    }
}
