<?php

namespace App\Http\Controllers;

use App\Enums\StatusLaporan;
use App\Models\Report;
use App\Services\MasterDataService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PublicReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly MasterDataService $master,
    ) {
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'aktif');
        if (! in_array($status, ['aktif', 'selesai', 'semua'], true)) {
            $status = 'aktif';
        }

        $query = Report::query()
            ->with(['facility.category', 'facility.location'])
            ->withCount('supporters')
            ->where('status', '!=', StatusLaporan::Digabung->value);

        if ($status === 'aktif') {
            $query->whereIn('status', [StatusLaporan::Pending->value, StatusLaporan::Diproses->value]);
        } elseif ($status === 'selesai') {
            $query->whereIn('status', [StatusLaporan::Selesai->value, StatusLaporan::Closed->value]);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('ticket_no', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location_detail', 'like', "%{$search}%")
                    ->orWhereHas('facility', function ($facility) use ($search) {
                        $facility->where('name', 'like', "%{$search}%")
                            ->orWhereHas('location', fn ($location) => $location
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('building', 'like', "%{$search}%"));
                    });
            });
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->whereHas('facility', fn ($facility) => $facility->where('category_id', $categoryId));
        }

        $items = $query->latest('id')->paginate(12)->withQueryString();
        $categories = $this->master->categories();

        $rawCounts = Report::query()
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as aktif_count, '.
                'SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as selesai_count',
                [
                    StatusLaporan::Pending->value,
                    StatusLaporan::Diproses->value,
                    StatusLaporan::Selesai->value,
                    StatusLaporan::Closed->value,
                ],
            )
            ->first();

        $counts = [
            'aktif' => (int) ($rawCounts->aktif_count ?? 0),
            'selesai' => (int) ($rawCounts->selesai_count ?? 0),
        ];

        return view('public.reports.index', compact('items', 'categories', 'status', 'counts'));
    }

    public function show(Report $report)
    {
        abort_if($report->status === StatusLaporan::Digabung, 404);

        $report->load([
            'facility.category',
            'facility.location',
            'statusLogs' => fn ($query) => $query->select(['id', 'report_id', 'to_status', 'created_at'])->oldest('id'),
        ])->loadCount('supporters');

        $user = auth()->user();
        $isOwner = $user && $report->reporter_id === $user->id;
        $isSupporter = $user?->isPelapor() ? $user->supports($report) : false;
        $canSupport = $user?->isPelapor() ? Gate::allows('support', $report) : false;
        $isSubscribed = $user?->isPelapor() ? $this->reports->isSubscribed($report, $user) : false;

        return view('public.reports.show', compact(
            'report',
            'isOwner',
            'isSupporter',
            'canSupport',
            'isSubscribed',
        ));
    }
}
