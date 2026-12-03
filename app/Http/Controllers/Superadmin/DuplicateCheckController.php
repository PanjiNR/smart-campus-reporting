<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\HasilCek;
use App\Http\Controllers\Controller;
use App\Models\DuplicateCheck;
use App\Services\MasterDataService;
use Illuminate\Http\Request;

class DuplicateCheckController extends Controller
{
    public function index(Request $request, MasterDataService $master)
    {
        $query = DuplicateCheck::query()
            ->with(['user', 'facility.location', 'report', 'matchedReport']);

        if ($decision = $request->query('decision')) {
            if (HasilCek::tryFrom($decision)) {
                $query->where('decision', $decision);
            }
        }

        if ($facilityId = $request->integer('facility_id')) {
            $query->where('facility_id', $facilityId);
        }

        if ($request->query('ai_status') === 'gagal') {
            $query->whereNotNull('ai_error');
        } elseif ($request->query('ai_status') === 'sukses') {
            $query->whereNull('ai_error');
        }

        if ($from = $request->date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $items = $query->latest('id')->paginate(20)->withQueryString();
        $facilities = $master->facilitiesWithLocation();

        $decisionCounts = DuplicateCheck::query()
            ->selectRaw('decision, COUNT(*) as total')
            ->groupBy('decision')
            ->pluck('total', 'decision');

        $summary = [
            'total' => (int) $decisionCounts->sum(),
            'confirmed' => (int) ($decisionCounts[HasilCek::DUPLIKAT_TERKONFIRMASI->value] ?? 0),
            'suspected' => (int) ($decisionCounts[HasilCek::DUPLIKAT_DUGAAN->value] ?? 0),
            'failed' => (int) ($decisionCounts[HasilCek::CEK_AI_GAGAL->value] ?? 0),
        ];

        return view('superadmin.duplicate-checks.index', compact('items', 'facilities', 'summary'));
    }
}
