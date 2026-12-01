<?php

namespace App\Http\Controllers\Pelapor;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\ReportSupporter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $reports = Report::query()->where('reporter_id', $user->id);

        $total = (clone $reports)->count();
        $active = (clone $reports)->active()->count();
        $resolved = (clone $reports)->whereIn('status', [StatusLaporan::Selesai, StatusLaporan::Closed])->count();
        $merged = (clone $reports)->where('status', StatusLaporan::Digabung)->count();
        $supported = ReportSupporter::where('user_id', $user->id)->count();

        $latest = (clone $reports)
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

        $statusCounts = collect(StatusLaporan::cases())
            ->mapWithKeys(fn (StatusLaporan $status) => [
                $status->value => (clone $reports)->where('status', $status)->count(),
            ]);

        $unread = $user->appNotifications()->whereNull('read_at')->count();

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
