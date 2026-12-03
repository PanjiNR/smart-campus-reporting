<?php

namespace App\Http\Controllers\Pelapor;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportSupporter;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, NotificationService $notifications)
    {
        $user = $request->user();

        $rawCounts = Report::query()
            ->where('reporter_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = collect(StatusLaporan::cases())
            ->mapWithKeys(fn (StatusLaporan $status) => [
                $status->value => (int) ($rawCounts[$status->value] ?? 0),
            ]);

        $total = $statusCounts->sum();
        $active = ($statusCounts[StatusLaporan::Pending->value] ?? 0)
            + ($statusCounts[StatusLaporan::Diproses->value] ?? 0);
        $resolved = ($statusCounts[StatusLaporan::Selesai->value] ?? 0)
            + ($statusCounts[StatusLaporan::Closed->value] ?? 0);
        $merged = $statusCounts[StatusLaporan::Digabung->value] ?? 0;

        $supported = ReportSupporter::where('user_id', $user->id)->count();

        $latest = Report::query()
            ->where('reporter_id', $user->id)
            ->with(['facility.location', 'priority', 'feedback'])
            ->latest()
            ->limit(5)
            ->get();

        $supportedReports = Report::query()
            ->whereHas('supporters', fn ($query) => $query->where('user_id', $user->id))
            ->with(['facility.location', 'priority'])
            ->latest()
            ->limit(4)
            ->get();

        $unread = $notifications->unreadCount($user);

        return view('pelapor.dashboard', compact(
            'user',
            'total',
            'active',
            'resolved',
            'merged',
            'supported',
            'latest',
            'supportedReports',
            'statusCounts',
            'unread',
        ));
    }
}
