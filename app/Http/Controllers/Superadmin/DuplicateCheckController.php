<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\HasilCek;
use App\Http\Controllers\Controller;
use App\Models\DuplicateCheck;
use App\Models\Facility;
use Illuminate\Http\Request;

class DuplicateCheckController extends Controller
{
    public function index(Request $request)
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
        $facilities = Facility::with('location')->orderBy('name')->get();

        $summary = [
            'total' => DuplicateCheck::count(),
            'confirmed' => DuplicateCheck::where('decision', HasilCek::DUPLIKAT_TERKONFIRMASI)->count(),
            'suspected' => DuplicateCheck::where('decision', HasilCek::DUPLIKAT_DUGAAN)->count(),
            'failed' => DuplicateCheck::where('decision', HasilCek::CEK_AI_GAGAL)->count(),
        ];

        return view('superadmin.duplicate-checks.index', compact('items', 'facilities', 'summary'));
    }
}
