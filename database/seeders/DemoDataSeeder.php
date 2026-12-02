<?php

namespace Database\Seeders;

use App\Enums\HasilCek;
use App\Enums\StatusCekAI;
use App\Enums\StatusLaporan;
use App\Models\DuplicateCheck;
use App\Models\Facility;
use App\Models\Feedback;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Report;
use App\Models\ReportStatusLog;
use App\Models\ReportSupporter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('smart_campus.demo_data', false)) {
            return;
        }

        if (config('filesystems.default') !== 'local') {
            $this->command?->warn('Demo data dilewati karena FILESYSTEM_DISK bukan local.');

            return;
        }

        if (Report::query()->exists()) {
            return;
        }

        $users = User::whereIn('username', ['sarpras', 'pelapor1', 'pelapor2'])->get()->keyBy('username');
        if ($users->count() < 3) {
            return;
        }

        $priorities = Priority::pluck('id', 'name');
        $ac = $this->facility('AC', 'Ruang 3.2');
        $projector = $this->facility('Proyektor', 'Ruang 4.1');
        $lamp = $this->facility('Lampu TL', 'Lab Komputer 1');
        $chair = $this->facility('Kursi Kuliah', 'Ruang 2.3');
        $door = $this->facility('Pintu Ruang', 'Ruang 2.3');

        if (! $ac || ! $projector || ! $lamp || ! $chair || ! $door) {
            return;
        }

        [$photo1, $hash1] = $this->makePhoto(1, 'AC bocor - Ruang 3.2');
        [$photo2, $hash2] = $this->makePhoto(2, 'Air menetes - Ruang 3.2');
        [$photo3, $hash3] = $this->makePhoto(3, 'Proyektor mati - Ruang 4.1');
        [$photo4, $hash4] = $this->makePhoto(4, 'Lampu berkedip - Lab Komputer');
        [$photo5, $hash5] = $this->makePhoto(5, 'Kursi patah - Ruang 2.3');
        [$photo6, $hash6] = $this->makePhoto(6, 'Proyektor mati total - Ruang 4.1');
        [$photo7, $hash7] = $this->makePhoto(7, 'Engsel pintu longgar - Ruang 2.3');

        $year = now()->format('Y');
        $ticket = fn (int $n) => 'LPR-'.$year.'-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT);

        $report1 = Report::create([
            'ticket_no' => $ticket(1),
            'reporter_id' => $users['pelapor1']->id,
            'facility_id' => $ac->id,
            'priority_id' => null,
            'location_detail' => 'Dekat meja dosen, sisi kanan ruangan.',
            'description' => 'AC di Ruang 3.2 bocor dan air menetes ke lantai dekat meja dosen. Lantai menjadi licin.',
            'photo_path' => $photo1,
            'photo_sha256' => $hash1,
            'status' => StatusLaporan::Pending,
            'idempotency_key' => 'demo-key-1',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'created_at' => now()->subDays(9),
            'updated_at' => now()->subDays(9),
        ]);

        $report2 = Report::create([
            'ticket_no' => $ticket(2),
            'reporter_id' => $users['pelapor2']->id,
            'facility_id' => $ac->id,
            'priority_id' => null,
            'location_detail' => 'Di bawah unit AC, dekat jendela.',
            'description' => 'Air terus menetes dari unit AC di Ruang 3.2. Sudah dua hari lantai basah dan licin.',
            'photo_path' => $photo2,
            'photo_sha256' => $hash2,
            'status' => StatusLaporan::Pending,
            'idempotency_key' => 'demo-key-2',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => true,
            'suspected_parent_id' => $report1->id,
            'created_at' => now()->subDays(8),
            'updated_at' => now()->subDays(8),
        ]);

        $report3 = Report::create([
            'ticket_no' => $ticket(3),
            'reporter_id' => $users['pelapor1']->id,
            'facility_id' => $projector->id,
            'priority_id' => $priorities['Tinggi'] ?? null,
            'location_detail' => 'Proyektor gantung di plafon tengah ruangan.',
            'description' => 'Proyektor Ruang 4.1 tidak menampilkan gambar, hanya lampu indikator yang menyala.',
            'photo_path' => $photo3,
            'photo_sha256' => $hash3,
            'status' => StatusLaporan::Diproses,
            'idempotency_key' => 'demo-key-3',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'created_at' => now()->subDays(7),
            'updated_at' => now()->subDays(5),
        ]);

        $report4 = Report::create([
            'ticket_no' => $ticket(4),
            'reporter_id' => $users['pelapor2']->id,
            'facility_id' => $lamp->id,
            'priority_id' => $priorities['Sedang'] ?? null,
            'location_detail' => 'Lampu nomor dua dari pintu masuk.',
            'description' => 'Lampu TL di Lab Komputer 1 berkedip dan mati. Sangat mengganggu saat praktikum.',
            'photo_path' => $photo4,
            'photo_sha256' => $hash4,
            'status' => StatusLaporan::Selesai,
            'idempotency_key' => 'demo-key-4',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'completed_at' => now()->subDay(),
            'created_at' => now()->subDays(6),
            'updated_at' => now()->subDay(),
        ]);

        $report5 = Report::create([
            'ticket_no' => $ticket(5),
            'reporter_id' => $users['pelapor1']->id,
            'facility_id' => $chair->id,
            'priority_id' => $priorities['Rendah'] ?? null,
            'location_detail' => 'Baris ketiga dari depan, dekat jendela.',
            'description' => 'Sandaran kursi kuliah di Ruang 2.3 patah sehingga tidak bisa dipakai.',
            'photo_path' => $photo5,
            'photo_sha256' => $hash5,
            'status' => StatusLaporan::Closed,
            'idempotency_key' => 'demo-key-5',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'completed_at' => now()->subDays(3),
            'created_at' => now()->subDays(12),
            'updated_at' => now()->subDays(2),
        ]);

        $report6 = Report::create([
            'ticket_no' => $ticket(6),
            'reporter_id' => $users['pelapor2']->id,
            'facility_id' => $projector->id,
            'priority_id' => null,
            'location_detail' => 'Proyektor di plafon, dekat layar.',
            'description' => 'Proyektor di Ruang 4.1 mati total saat presentasi kelompok.',
            'photo_path' => $photo6,
            'photo_sha256' => $hash6,
            'status' => StatusLaporan::Digabung,
            'idempotency_key' => 'demo-key-6',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'suspected_parent_id' => $report3->id,
            'parent_id' => $report3->id,
            'reviewed_by' => $users['sarpras']->id,
            'reviewed_at' => now()->subDays(4),
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(4),
        ]);

        $report7 = Report::create([
            'ticket_no' => $ticket(7),
            'reporter_id' => $users['pelapor2']->id,
            'facility_id' => $door->id,
            'priority_id' => null,
            'location_detail' => 'Pintu utama ruang 2.3.',
            'description' => 'Pintu ruang 2.3 sulit ditutup, engsel longgar dan berisik saat digeser.',
            'photo_path' => $photo7,
            'photo_sha256' => $hash7,
            'status' => StatusLaporan::Pending,
            'idempotency_key' => 'demo-key-7',
            'ai_check_status' => StatusCekAI::Selesai,
            'ai_retry_count' => 0,
            'needs_review' => false,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $this->log($report1, null, StatusLaporan::Pending, $users['pelapor1']->id, 'Laporan dibuat.', now()->subDays(9));
        $this->log($report2, null, StatusLaporan::Pending, $users['pelapor2']->id, 'Laporan dibuat dan ditandai perlu tinjauan duplikat.', now()->subDays(8));
        $this->log($report3, null, StatusLaporan::Pending, $users['pelapor1']->id, 'Laporan dibuat.', now()->subDays(7));
        $this->log($report3, StatusLaporan::Pending, StatusLaporan::Diproses, $users['sarpras']->id, 'Prioritas Tinggi ditetapkan, perbaikan dijadwalkan.', now()->subDays(5));
        $this->log($report4, null, StatusLaporan::Pending, $users['pelapor2']->id, 'Laporan dibuat.', now()->subDays(6));
        $this->log($report4, StatusLaporan::Pending, StatusLaporan::Diproses, $users['sarpras']->id, 'Teknisi mengganti ballast lampu.', now()->subDays(4));
        $this->log($report4, StatusLaporan::Diproses, StatusLaporan::Selesai, $users['sarpras']->id, 'Lampu sudah diganti dan diuji.', now()->subDay());
        $this->log($report5, null, StatusLaporan::Pending, $users['pelapor1']->id, 'Laporan dibuat.', now()->subDays(12));
        $this->log($report5, StatusLaporan::Pending, StatusLaporan::Diproses, $users['sarpras']->id, 'Kursi diambil untuk diperbaiki.', now()->subDays(6));
        $this->log($report5, StatusLaporan::Diproses, StatusLaporan::Selesai, $users['sarpras']->id, 'Kursi sudah diganti dengan unit cadangan.', now()->subDays(3));
        $this->log($report5, StatusLaporan::Selesai, StatusLaporan::Closed, $users['pelapor1']->id, 'Feedback diterima dengan rating 5/5.', now()->subDays(2));
        $this->log($report6, null, StatusLaporan::Pending, $users['pelapor2']->id, 'Laporan dibuat, terdeteksi duplikat.', now()->subDays(5));
        $this->log($report6, StatusLaporan::Pending, StatusLaporan::Digabung, $users['sarpras']->id, "Digabung ke laporan induk {$report3->ticket_no}.", now()->subDays(4));
        $this->log($report7, null, StatusLaporan::Pending, $users['pelapor2']->id, 'Laporan dibuat.', now()->subDays(2));

        ReportSupporter::firstOrCreate(
            ['report_id' => $report3->id, 'user_id' => $users['pelapor2']->id],
            ['note' => 'Saya juga mengalami proyektor mati di ruang yang sama.', 'created_at' => now()->subDays(5)],
        );
        ReportSupporter::firstOrCreate(
            ['report_id' => $report1->id, 'user_id' => $users['pelapor2']->id],
            ['note' => 'Air juga menetes di dekat meja saya.', 'created_at' => now()->subDays(8)],
        );

        Feedback::create([
            'report_id' => $report5->id,
            'user_id' => $users['pelapor1']->id,
            'rating' => 5,
            'review' => 'Perbaikan cepat, kursi pengganti nyaman. Terima kasih Sarpras!',
            'created_at' => now()->subDays(2),
        ]);

        DuplicateCheck::create([
            'user_id' => $users['pelapor2']->id,
            'facility_id' => $ac->id,
            'report_id' => $report2->id,
            'matched_report_id' => $report1->id,
            'candidate_ids' => [$report1->id],
            'decision' => HasilCek::DUPLIKAT_DUGAAN,
            'confidence' => 0.72,
            'reason' => 'Keduanya membahas AC bocor di Ruang 3.2, namun detail gejala sedikit berbeda.',
            'model' => config('smart_campus.gemini.model'),
            'latency_ms' => 1240,
            'request_hash' => hash('sha256', 'demo-hash-2'),
            'created_at' => now()->subDays(8),
        ]);

        DuplicateCheck::create([
            'user_id' => $users['pelapor2']->id,
            'facility_id' => $projector->id,
            'report_id' => $report6->id,
            'matched_report_id' => $report3->id,
            'candidate_ids' => [$report3->id],
            'decision' => HasilCek::DUPLIKAT_TERKONFIRMASI,
            'confidence' => 0.93,
            'reason' => 'Objek dan jenis kerusakan sama: proyektor di Ruang 4.1 tidak menyala.',
            'model' => config('smart_campus.gemini.model'),
            'latency_ms' => 980,
            'request_hash' => hash('sha256', 'demo-hash-6'),
            'created_at' => now()->subDays(5),
        ]);

        DuplicateCheck::create([
            'user_id' => $users['pelapor1']->id,
            'facility_id' => $projector->id,
            'report_id' => null,
            'matched_report_id' => $report3->id,
            'candidate_ids' => [$report3->id],
            'decision' => HasilCek::DUPLIKAT_TERKONFIRMASI,
            'confidence' => 0.91,
            'reason' => 'Foto dan deskripsi menunjukkan kerusakan proyektor yang sama.',
            'model' => config('smart_campus.gemini.model'),
            'latency_ms' => 870,
            'request_hash' => hash('sha256', 'demo-hash-prevented'),
            'created_at' => now()->subDays(3),
        ]);

        foreach ([$report1, $report2, $report3, $report4, $report5, $report6, $report7] as $report) {
            Notification::create([
                'user_id' => $report->reporter_id,
                'report_id' => $report->id,
                'type' => 'report_status_changed',
                'title' => "Status laporan {$report->ticket_no}",
                'body' => 'Status laporan saat ini: '.$report->status->label().'.',
                'status' => 'sent',
                'attempts' => 1,
                'sent_at' => $report->updated_at,
                'created_at' => $report->updated_at,
            ]);
        }

        Notification::create([
            'user_id' => $users['sarpras']->id,
            'report_id' => $report2->id,
            'type' => 'report_needs_review',
            'title' => 'Laporan perlu ditinjau',
            'body' => "Laporan {$report2->ticket_no} diduga duplikat dan menunggu keputusan Sarpras.",
            'status' => 'sent',
            'attempts' => 1,
            'sent_at' => now()->subDays(8),
            'created_at' => now()->subDays(8),
        ]);

        $this->command?->info('Demo data berhasil dibuat: 7 laporan, pendukung, feedback, dan log pemeriksaan.');
    }

    private function facility(string $name, string $locationName): ?Facility
    {
        return Facility::where('name', $name)
            ->whereHas('location', fn ($query) => $query->where('name', $locationName))
            ->first();
    }

    private function log(Report $report, ?StatusLaporan $from, StatusLaporan $to, int $actorId, string $note, $at): void
    {
        ReportStatusLog::create([
            'report_id' => $report->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $actorId,
            'note' => $note,
            'created_at' => $at,
        ]);
    }

    /**
     * Membuat foto contoh dengan GD agar UI langsung terlihat hidup.
     *
     * @return array{0:string,1:string}
     */
    private function makePhoto(int $index, string $caption): array
    {
        $path = 'demo/report-'.$index.'.png';

        if (function_exists('imagecreatetruecolor')) {
            $width = 900;
            $height = 560;
            $image = imagecreatetruecolor($width, $height);
            $palette = [
                [37, 99, 235],
                [16, 185, 129],
                [245, 158, 11],
                [239, 68, 68],
                [139, 92, 246],
                [14, 165, 233],
                [100, 116, 139],
            ];
            [$r, $g, $b] = $palette[($index - 1) % count($palette)];

            for ($y = 0; $y < $height; $y++) {
                $ratio = $y / $height;
                $color = imagecolorallocate(
                    $image,
                    (int) ($r * (0.45 + 0.55 * $ratio)),
                    (int) ($g * (0.45 + 0.55 * $ratio)),
                    (int) ($b * (0.45 + 0.55 * $ratio)),
                );
                imageline($image, 0, $y, $width, $y, $color);
            }

            $white = imagecolorallocate($image, 255, 255, 255);
            $soft = imagecolorallocate($image, 226, 232, 240);
            imagefilledrectangle($image, 60, 70, $width - 60, $height - 70, imagecolorallocate($image, 15, 23, 42));
            imagestring($image, 5, 95, 115, 'SMART CAMPUS REPORTING', $white);
            imagestring($image, 4, 95, 160, 'Foto bukti demo #'.$index, $soft);
            imagestring($image, 4, 95, 210, mb_substr($caption, 0, 58), $white);
            imagestring($image, 3, 95, 300, 'Laporan contoh untuk pengujian lokal.', $soft);
            imagestring($image, 3, 95, 330, 'Ganti dengan foto asli saat membuat laporan.', $soft);

            ob_start();
            imagepng($image);
            $bytes = (string) ob_get_clean();
            imagedestroy($image);
        } else {
            $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        }

        Storage::disk('local')->put($path, $bytes);

        return [$path, hash('sha256', $bytes)];
    }
}
