<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CronController extends Controller
{
    public function __invoke(
        Request $request,
        NotificationService $notifications,
        ReportService $reports,
    ): JsonResponse {
        $secret = (string) config('smart_campus.cron.secret');
        $header = (string) $request->header('Authorization', '');

        if ($secret === '' || ! hash_equals('Bearer '.$secret, $header)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $result = [
            'notifications' => null,
            'ai_recheck' => null,
            'pending_cleanup' => null,
            'errors' => [],
        ];

        try {
            $result['notifications'] = $notifications->deliverDue(25);
        } catch (Throwable $exception) {
            $result['errors'][] = 'notifications: '.$exception->getMessage();
        }

        try {
            $result['ai_recheck'] = $reports->recheckFailedChecks(5);
        } catch (Throwable $exception) {
            $result['errors'][] = 'ai_recheck: '.$exception->getMessage();
        }

        try {
            $result['pending_cleanup'] = $reports->cleanupPendingPhotos();
        } catch (Throwable $exception) {
            $result['errors'][] = 'pending_cleanup: '.$exception->getMessage();
        }

        return response()->json([
            'ok' => $result['errors'] === [],
            'ran_at' => now()->toIso8601String(),
            'result' => $result,
        ]);
    }
}
