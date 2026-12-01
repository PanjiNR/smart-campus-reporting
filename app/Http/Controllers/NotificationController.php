<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function index(Request $request)
    {
        $items = Notification::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20);

        return view('notifications.index', compact('items'));
    }

    public function poll(Request $request)
    {
        return response()->json($this->notifications->poll($request->user()));
    }

    public function read(Request $request, Notification $notification)
    {
        $this->notifications->markRead($notification, $request->user());

        if ($notification->report_id) {
            if ($request->user()->isPelapor() && in_array($notification->type, ['duplicate_detected', 'watched_report_resolved', 'watch_confirmed'], true)) {
                return redirect()->route('reports.public.show', $notification->report_id);
            }

            return redirect()->route(
                $request->user()->isPelapor() ? 'pelapor.reports.show' : ($request->user()->isSarpras() ? 'sarpras.reports.show' : 'notifications.index'),
                $notification->report_id,
            );
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $this->notifications->markAllRead($request->user());

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
