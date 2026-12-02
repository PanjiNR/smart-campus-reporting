<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewDecisionRequest;
use App\Models\Report;
use App\Services\ReportService;

class ReviewController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function index()
    {
        $items = Report::query()
            ->where('status', \App\Enums\StatusLaporan::Pending)
            ->where('needs_review', true)
            ->with(['facility.location', 'reporter', 'suspectedParent', 'priority'])
            ->withCount('supporters')
            ->latest()
            ->paginate(12);

        return view('sarpras.review.index', compact('items'));
    }

    public function show(Report $report)
    {
        abort_unless($report->needs_review && $report->status === \App\Enums\StatusLaporan::Pending, 404);

        $report->load([
            'facility.category',
            'facility.location',
            'reporter',
            'priority',
            'supporters.user',
            'statusLogs.actor',
            'duplicateChecks.user',
        ]);

        $parent = $report->suspected_parent_id
            ? Report::with(['facility.location', 'reporter', 'priority', 'supporters.user'])->find($report->suspected_parent_id)
            : null;

        return view('sarpras.review.show', compact('report', 'parent'));
    }

    public function decide(ReviewDecisionRequest $request, Report $report)
    {
        if ($request->validated('action') === 'merge') {
            $this->reports->mergeDuplicate($report, $request->user(), $request->validated('note'));

            return redirect()
                ->route('sarpras.review.index')
                ->with('success', 'Laporan berhasil digabung ke laporan induk. Pelapor menjadi pendukung.');
        }

        $this->reports->rejectDuplicate($report, $request->user(), $request->validated('note'));

        return redirect()
            ->route('sarpras.review.index')
            ->with('success', 'Laporan dinyatakan bukan duplikat dan lanjut ke alur normal.');
    }
}
