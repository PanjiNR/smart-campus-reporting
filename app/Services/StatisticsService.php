<?php

namespace App\Services;

use App\Enums\HasilCek;
use App\Enums\StatusLaporan;
use App\Models\DuplicateCheck;
use App\Models\Report;
use App\Models\ReportSupporter;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class StatisticsService
{
    public function summary(?CarbonInterface $from = null, ?CarbonInterface $to = null, ?int $categoryId = null, ?int $locationId = null): array
    {
        $reports = Report::query()
            ->with(['facility.category', 'facility.location', 'feedback', 'priority'])
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when($categoryId, fn ($query) => $query->whereHas('facility', fn ($inner) => $inner->where('category_id', $categoryId)))
            ->when($locationId, fn ($query) => $query->whereHas('facility', fn ($inner) => $inner->where('location_id', $locationId)))
            ->get();

        $statusCounts = collect(StatusLaporan::cases())
            ->mapWithKeys(fn (StatusLaporan $status) => [$status->value => $reports->where('status', $status)->count()]);

        $decisionCounts = DuplicateCheck::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when($categoryId, fn ($query) => $query->whereHas('facility', fn ($inner) => $inner->where('category_id', $categoryId)))
            ->when($locationId, fn ($query) => $query->whereHas('facility', fn ($inner) => $inner->where('location_id', $locationId)))
            ->selectRaw('decision, COUNT(*) as total')
            ->groupBy('decision')
            ->pluck('total', 'decision');

        $duplicatesPrevented = (int) ($decisionCounts[HasilCek::DUPLIKAT_TERKONFIRMASI->value] ?? 0);
        $suspected = (int) ($decisionCounts[HasilCek::DUPLIKAT_DUGAAN->value] ?? 0);
        $aiFailed = (int) ($decisionCounts[HasilCek::CEK_AI_GAGAL->value] ?? 0);
        $totalChecks = (int) $decisionCounts->sum();

        $supporters = ReportSupporter::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()))
            ->count();

        $merged = $reports->where('status', StatusLaporan::Digabung)->count();
        $rejectedReviews = $reports
            ->where('needs_review', false)
            ->whereNotNull('reviewed_at')
            ->whereNull('parent_id')
            ->where('status', '!=', StatusLaporan::Digabung)
            ->count();
        $reviewTotal = $merged + $rejectedReviews;

        $completed = $reports->filter(fn (Report $report) => $report->completed_at !== null);
        $avgCompletionHours = $completed->isEmpty()
            ? null
            : round($completed->avg(fn (Report $report) => $report->created_at->diffInMinutes($report->completed_at) / 60), 1);

        $rated = $reports->filter(fn (Report $report) => $report->feedback !== null);
        $avgRating = $rated->isEmpty() ? null : round($rated->avg(fn (Report $report) => $report->feedback->rating), 1);

        $activeCount = $reports->whereIn('status', [StatusLaporan::Pending, StatusLaporan::Diproses])->count();
        $uniqueCount = $reports->where('status', '!=', StatusLaporan::Digabung)->count();

        $perCategory = $reports
            ->groupBy(fn (Report $report) => $report->facility?->category?->name ?? 'Tanpa kategori')
            ->map(fn (Collection $group, $name) => ['label' => $name, 'total' => $group->count()])
            ->sortByDesc('total')
            ->values();

        $perLocation = $reports
            ->groupBy(fn (Report $report) => $report->facility?->location?->name ?? 'Tanpa lokasi')
            ->map(fn (Collection $group, $name) => ['label' => $name, 'total' => $group->count()])
            ->sortByDesc('total')
            ->values();

        $months = collect(range(5, 0))->map(function (int $offset) use ($reports) {
            $month = now()->subMonths($offset);
            $count = $reports->filter(fn (Report $report) => $report->created_at->isSameMonth($month))->count();

            return ['label' => $month->translatedFormat('M Y'), 'total' => $count];
        });

        return [
            'total' => $reports->count(),
            'unique' => $uniqueCount,
            'active' => $activeCount,
            'status_counts' => $statusCounts,
            'duplicates_prevented' => $duplicatesPrevented,
            'suspected' => $suspected,
            'ai_failed' => $aiFailed,
            'total_checks' => $totalChecks,
            'supporters' => $supporters,
            'review_accuracy' => $reviewTotal > 0 ? round(($merged / $reviewTotal) * 100, 1) : null,
            'avg_completion_hours' => $avgCompletionHours,
            'avg_rating' => $avgRating,
            'per_category' => $perCategory,
            'per_location' => $perLocation,
            'per_month' => $months,
            'priority_counts' => $reports
                ->groupBy(fn (Report $report) => $report->priority?->name ?? 'Belum ditetapkan')
                ->map(fn (Collection $group, $name) => ['label' => $name, 'total' => $group->count()])
                ->values(),
        ];
    }
}
