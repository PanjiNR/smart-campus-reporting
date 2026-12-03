<?php

namespace App\Services;

use App\Enums\RoleNama;
use App\Enums\StatusLaporan;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public function create(
        User|int $user,
        string $type,
        string $title,
        string $body,
        ?Report $report = null,
        string $status = 'pending',
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        $notification = Notification::create([
            'user_id' => $userId,
            'report_id' => $report?->id,
            'type' => $type,
            'title' => Str::limit($title, 200, ''),
            'body' => $body,
            'status' => $status,
            'attempts' => 0,
            'next_retry_at' => now(),
            'created_at' => now(),
        ]);

        Cache::forget("notifications.unread.{$userId}");

        return $notification;
    }

    public function toRole(RoleNama $role, string $type, string $title, string $body, ?Report $report = null): int
    {
        $users = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->where('name', $role->value))
            ->get();

        foreach ($users as $user) {
            $this->create($user, $type, $title, $body, $report);
        }

        return $users->count();
    }

    public function notifyStatusChanged(Report $report, StatusLaporan $from, StatusLaporan $to, ?User $actor = null): int
    {
        $report->loadMissing(['reporter', 'supporters.user']);

        $recipients = collect([$report->reporter])
            ->merge($report->supporters->pluck('user'))
            ->filter()
            ->unique('id');

        $title = "Status laporan {$report->ticket_no} berubah";
        $body = "Status berubah dari {$from->label()} menjadi {$to->label()}.";

        foreach ($recipients as $recipient) {
            $this->create($recipient, 'report_status_changed', $title, $body, $report);
        }

        return $recipients->count();
    }

    public function notifySupporters(Report $report, string $type, string $title, string $body): int
    {
        $report->loadMissing('supporters.user');
        $count = 0;

        foreach ($report->supporters as $supporter) {
            if ($supporter->user) {
                $this->create($supporter->user, $type, $title, $body, $report);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Mengirim notifikasi yang jatuh tempo. Kanal utama tetap kotak masuk in-app;
     * email hanya dikirim bila mailer bukan "log".
     */
    public function deliverDue(int $limit = 25): array
    {
        $notifications = Notification::query()
            ->with(['user', 'report'])
            ->whereIn('status', ['pending', 'failed'])
            ->where(fn ($query) => $query->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now()))
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $sent = 0;
        $retried = 0;

        foreach ($notifications as $notification) {
            try {
                if (config('mail.default') !== 'log' && $notification->user?->email) {
                    Mail::raw($notification->body, function ($message) use ($notification) {
                        $message->to($notification->user->email, $notification->user->name)
                            ->subject($notification->title);
                    });
                }

                $notification->update([
                    'status' => 'sent',
                    'attempts' => $notification->attempts + 1,
                    'last_error' => null,
                    'sent_at' => now(),
                    'next_retry_at' => null,
                ]);
                $sent++;
            } catch (Throwable $exception) {
                $attempts = $notification->attempts + 1;
                $delays = [5, 15, 60];
                $notification->update([
                    'status' => $attempts >= 3 ? 'failed' : 'pending',
                    'attempts' => $attempts,
                    'last_error' => Str::limit($exception->getMessage(), 500),
                    'next_retry_at' => $attempts >= 3 ? null : now()->addMinutes($delays[$attempts - 1] ?? 60),
                ]);
                $retried++;
            }
        }

        return ['sent' => $sent, 'retried' => $retried, 'checked' => $notifications->count()];
    }

    public function unreadCount(User $user): int
    {
        return (int) Cache::remember(
            "notifications.unread.{$user->id}",
            30,
            fn () => Notification::where('user_id', $user->id)->whereNull('read_at')->count(),
        );
    }

    public function poll(User $user): array
    {
        return [
            'unread' => $this->unreadCount($user),
            'items' => Notification::where('user_id', $user->id)
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (Notification $notification) => [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'body' => Str::limit($notification->body, 120),
                    'read' => $notification->read_at !== null,
                    'report_id' => $notification->report_id,
                    'created_at' => $notification->created_at?->diffForHumans(),
                ]),
        ];
    }

    public function markRead(Notification $notification, User $user): void
    {
        if ($notification->user_id !== $user->id) {
            abort(403);
        }

        $notification->update(['read_at' => now()]);
        Cache::forget("notifications.unread.{$user->id}");
    }

    public function markAllRead(User $user): int
    {
        $updated = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        Cache::forget("notifications.unread.{$user->id}");

        return $updated;
    }
}
