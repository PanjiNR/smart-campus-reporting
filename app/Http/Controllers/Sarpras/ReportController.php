<?php

namespace App\Http\Controllers\Sarpras;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePriorityRequest;
use App\Http\Requests\UpdateStatusRequest;
use App\Models\Priority;
use App\Models\Report;
use App\Services\MasterDataService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly MasterDataService $master,
    ) {
    }

    public function index(Request $request)
    {
        $query = Report::query()
            ->with(['facility.location', 'facility.category', 'reporter', 'priority', 'feedback'])
            ->withCount('supporters');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('ticket_no', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location_detail', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if (StatusLaporan::tryFrom($status)) {
                $query->where('status', $status);
            }
        }

        if ($priorityId = $request->integer('priority_id')) {
            $query->where('priority_id', $priorityId);
        }

        if ($facilityId = $request->integer('facility_id')) {
            $query->where('facility_id', $facilityId);
        }

        if ($request->boolean('review')) {
            $query->where('needs_review', true);
        }

        if ($from = $request->date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $items = $query->latest()->paginate(12)->withQueryString();
        $priorities = $this->master->priorities();
        $facilities = $this->master->facilitiesWithLocation();

        return view('sarpras.reports.index', compact('items', 'priorities', 'facilities'));
    }

    public function show(Report $report)
    {
        $report->load([
            'facility.category',
            'facility.location',
            'reporter',
            'priority',
            'supporters.user',
            'statusLogs.actor',
            'feedback.user',
            'parent',
            'suspectedParent',
            'duplicateChecks.user',
            'mergedReports',
        ]);

        $priorities = $this->master->priorities();
        $nextStatuses = collect($report->status->allowedNextStatuses())
            ->reject(fn (StatusLaporan $status) => in_array($status, [StatusLaporan::Digabung, StatusLaporan::Closed], true))
            ->values();

        return view('sarpras.reports.show', compact('report', 'priorities', 'nextStatuses'));
    }

    public function updatePriority(UpdatePriorityRequest $request, Report $report)
    {
        $priority = Priority::findOrFail($request->integer('priority_id'));
        $this->reports->assignPriority($report, $priority, $request->user());

        return back()->with('success', 'Prioritas laporan diperbarui menjadi '.$priority->name.'.');
    }

    public function updateStatus(UpdateStatusRequest $request, Report $report)
    {
        $status = StatusLaporan::from($request->validated('status'));
        $this->reports->updateStatus($report, $status, $request->user(), $request->validated('note'));

        return back()->with('success', 'Status laporan berhasil diubah menjadi '.$status->label().'.');
    }
}
