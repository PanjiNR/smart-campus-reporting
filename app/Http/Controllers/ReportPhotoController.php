<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportPhotoController extends Controller
{
    public function __invoke(Report $report): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorize('view', $report);

        $diskName = config('filesystems.default');
        $disk = Storage::disk($diskName);

        abort_unless($disk->exists($report->photo_path), 404, 'Foto laporan tidak ditemukan.');

        if ($diskName === 'supabase' || $diskName === 's3') {
            try {
                return redirect()->away($disk->temporaryUrl($report->photo_path, now()->addMinutes(10)));
            } catch (\Throwable) {
                // Jatuh ke streaming langsung bila temporary URL tidak tersedia.
            }
        }

        return $disk->response($report->photo_path);
    }
}
