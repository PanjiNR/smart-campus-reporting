<?php

namespace App\Http\Controllers\Pelapor;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmDuplicateRequest;
use App\Http\Requests\FeedbackRequest;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\SupportReportRequest;
use App\Models\Report;
use App\Models\ReportSupporter;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Report::query()
            ->with(['facility.location', 'facility.category', 'priority', 'feedback'])
            ->where(function ($builder) use ($user) {
                $builder->where('reporter_id', $user->id)
                    ->orWhereHas('supporters', fn ($supporters) => $supporters->where('user_id', $user->id));
            });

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

        if ($facilityId = $request->integer('facility_id')) {
            $query->where('facility_id', $facilityId);
        }

        if ($from = $request->date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $items = $query->latest()->paginate(10)->withQueryString();
        $facilities = \App\Models\Facility::with('location')->orderBy('name')->get();

        return view('pelapor.reports.index', compact('items', 'facilities'));
    }

    public function create()
    {
        session()->forget('duplicate_result');

        $facilities = \App\Models\Facility::query()
            ->with(['category', 'location'])
            ->where('is_active', true)
            ->whereHas('location')
            ->get()
            ->sortBy(fn ($facility) => ($facility->category?->name ?? '').' '.$facility->location?->name.' '.$facility->name);

        $grouped = $facilities->groupBy(fn ($facility) => $facility->category?->name ?? 'Lainnya');

        return view('pelapor.reports.create', compact('facilities', 'grouped'));
    }

    public function store(StoreReportRequest $request)
    {
        $result = $this->reports->create($request->user(), $request->validated(), $request->file('photo'));

        if (in_array($result->outcome, ['duplicate_confirmed', 'duplicate_suspected'], true)) {
            session()->put('duplicate_result', [
                'decision' => $result->check?->decision->value ?? $result->outcome,
                'facility_id' => $request->integer('facility_id'),
                'parent_id' => $result->parent?->id,
                'candidate_ids' => $result->candidates?->pluck('id')->map(fn ($id) => (int) $id)->all() ?? [],
                'confidence' => $result->check?->confidence ?? 0,
                'reason' => $result->check?->reason,
                'pending_token' => $result->pendingToken,
                'needs_choice' => $result->outcome === 'duplicate_suspected',
            ]);

            return redirect()->route('pelapor.reports.duplicate');
        }

        return redirect()
            ->route('pelapor.reports.show', $result->report)
            ->with('success', $result->message ?? 'Laporan berhasil dibuat.');
    }

    public function duplicate()
    {
        $payload = session('duplicate_result');

        if (! is_array($payload)) {
            return redirect()->route('pelapor.reports.create')
                ->with('error', 'Data pemeriksaan duplikat tidak ditemukan. Silakan isi formulir kembali.');
        }

        $candidates = Report::query()
            ->with(['facility.location', 'priority', 'reporter'])
            ->whereIn('id', $payload['candidate_ids'] ?? [])
            ->get();

        $parent = isset($payload['parent_id']) ? Report::with('facility.location')->find($payload['parent_id']) : null;

        return view('pelapor.reports.duplicate', compact('payload', 'candidates', 'parent'));
    }

    public function confirm(ConfirmDuplicateRequest $request)
    {
        $payload = session('duplicate_result');
        if (! is_array($payload)) {
            return redirect()->route('pelapor.reports.create')
                ->with('error', 'Sesi pemeriksaan duplikat sudah berakhir. Silakan buat laporan ulang.');
        }

        $data = $request->validated();
        $token = $data['token'] ?? $payload['pending_token'] ?? null;
        $action = $data['action'];

        try {
            if ($action === 'keep') {
                if (! $token) {
                    throw ValidationException::withMessages([
                        'action' => 'Pilihan tetap kirim hanya tersedia untuk laporan dengan dugaan duplikat.',
                    ]);
                }

                $result = $this->reports->confirmPending($request->user(), $token, 'keep');
                session()->forget('duplicate_result');

                return redirect()
                    ->route('pelapor.reports.show', $result->report)
                    ->with('success', 'Laporan tetap dikirim dan ditandai perlu tinjauan Petugas Sarpras.');
            }

            if ($token) {
                $result = $this->reports->confirmPending(
                    $request->user(),
                    $token,
                    'link',
                    isset($data['parent_id']) ? (int) $data['parent_id'] : null,
                );
                $target = $result->parent;
            } else {
                $target = Report::findOrFail($data['parent_id'] ?? $payload['parent_id'] ?? 0);
                abort_unless((int) $target->facility_id === (int) ($payload['facility_id'] ?? 0), 403);
                $this->reports->addSupporter($target, $request->user(), 'Bergabung dari hasil pemeriksaan duplikat.');
            }

            session()->forget('duplicate_result');

            return redirect()
                ->route('pelapor.reports.show', $target)
                ->with('success', 'Anda tercatat sebagai pendukung laporan induk. Notifikasi progres akan dikirim ke akun ini.');
        } catch (ValidationException $exception) {
            throw $exception;
        }
    }

    public function cancelDuplicate()
    {
        session()->forget('duplicate_result');

        return redirect()->route('pelapor.reports.create')
            ->with('success', 'Pembuatan laporan dibatalkan.');
    }

    public function show(Request $request, Report $report)
    {
        $this->authorize('view', $report);

        $report->load([
            'facility.category',
            'facility.location',
            'reporter',
            'priority',
            'supporters.user',
            'statusLogs.actor',
            'feedback',
            'parent',
            'suspectedParent',
            'duplicateChecks',
        ]);

        $isOwner = $report->reporter_id === $request->user()->id;
        $isSupporter = $request->user()->supports($report);
        $canSupport = Gate::allows('support', $report);
        $canFeedback = Gate::allows('feedback', $report);

        return view('pelapor.reports.show', compact('report', 'isOwner', 'isSupporter', 'canSupport', 'canFeedback'));
    }

    public function support(SupportReportRequest $request, Report $report)
    {
        $this->authorize('support', $report);

        $created = $this->reports->addSupporter($report, $request->user(), $request->validated('note'));

        return back()->with(
            'success',
            $created
                ? 'Anda berhasil bergabung sebagai pendukung laporan ini.'
                : 'Anda sudah terdaftar sebagai pendukung laporan ini.',
        );
    }

    public function feedback(FeedbackRequest $request, Report $report)
    {
        $this->authorize('feedback', $report);

        $this->reports->submitFeedback(
            $report,
            $request->user(),
            (int) $request->validated('rating'),
            $request->validated('review'),
        );

        return redirect()
            ->route('pelapor.reports.show', $report)
            ->with('success', 'Terima kasih. Feedback tersimpan dan laporan ditutup.');
    }
}
