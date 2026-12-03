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
        $monthStart = now()->startOfMonth()->toDateTimeString();

        $metrics = Report::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as processing_count, '.
                'SUM(CASE WHEN status = ? AND needs_review = true THEN 1 ELSE 0 END) as needs_review_count, '.
                'SUM(CASE WHEN status = ? AND priority_id IS NULL THEN 1 ELSE 0 END) as unassigned_count, '.
                'SUM(CASE WHEN status IN (?, ?) AND completed_at >= ? THEN 1 ELSE 0 END) as completed_month_count',
                [
                    StatusLaporan::Pending->value,
                    StatusLaporan::Diproses->value,
                    StatusLaporan::Pending->value,
                    StatusLaporan::Pending->value,
                    StatusLaporan::Selesai->value,
                    StatusLaporan::Closed->value,
                    $monthStart,
                ],
            )
            ->first();

        $pending = (int) ($metrics->pending_count ?? 0);
        $processing = (int) ($metrics->processing_count ?? 0);
        $needsReview = (int) ($metrics->needs_review_count ?? 0);
        $unassigned = (int) ($metrics->unassigned_count ?? 0);
        $completedThisMonth = (int) ($metrics->completed_month_count ?? 0);

        $latest = Report::query()
            ->with(['facility.location', 'facility.category', 'reporter', 'priority'])
            ->latest()
            ->limit(6)
            ->get();

        $reviewPreview = $needsReview > 0
            ? Report::query()
                ->where('status', StatusLaporan::Pending)
                ->where('needs_review', true)
                ->with(['facility.location', 'suspectedParent', 'reporter'])
                ->latest()
                ->limit(4)
                ->get()
            : collect();

        $priorityCounts = Report::query()
            ->leftJoin('priorities', 'reports.priority_id', '=', 'priorities.id')
            ->whereIn('reports.status', [StatusLaporan::Pending->value, StatusLaporan::Diproses->value])
            ->selectRaw("COALESCE(priorities.name, 'Belum ditetapkan') as priority_name, COUNT(*) as total")
            ->groupBy('priorities.name')
            ->pluck('total', 'priority_name')
            ->map(fn ($count) => (int) $count);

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
