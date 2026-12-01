<?php

namespace App\Services;

use App\Enums\HasilCek;
use App\Enums\RoleNama;
use App\Enums\StatusCekAI;
use App\Enums\StatusLaporan;
use App\Models\Facility;
use App\Models\Feedback;
use App\Models\Priority;
use App\Models\Report;
use App\Models\ReportStatusLog;
use App\Models\ReportSupporter;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReportService
{
    public function __construct(
        private readonly DuplicateDetectionService $duplicates,
        private readonly NotificationService $notifications,
    ) {
    }

    public static function normalizeDescription(string $text): string
    {
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    public function create(User $reporter, array $data, UploadedFile $photo): CreateReportResult
    {
        $facility = Facility::query()
            ->with(['location', 'category'])
            ->whereKey($data['facility_id'])
            ->where('is_active', true)
            ->first();

        if (! $facility) {
            throw ValidationException::withMessages([
                'facility_id' => 'Fasilitas tidak ditemukan atau sudah dinonaktifkan.',
            ]);
        }

        $idempotencyKey = (string) $data['idempotency_key'];

        // Pengiriman ulang mengembalikan laporan yang sudah ada (unique index + cek aplikasi).
        $existing = Report::query()
            ->where('reporter_id', $reporter->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return CreateReportResult::idempotent($existing);
        }

        $limit = max(1, (int) config('smart_campus.report.rate_limit_per_hour', 5));
        $countLastHour = Report::query()
            ->where('reporter_id', $reporter->id)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($countLastHour >= $limit) {
            throw ValidationException::withMessages([
                'description' => "Batas {$limit} laporan per jam tercapai. Silakan coba lagi nanti.",
            ]);
        }

        $description = self::normalizeDescription((string) $data['description']);
        $locationDetail = self::normalizeDescription((string) $data['location_detail']);
        $disk = config('filesystems.default');
        $pendingPath = $photo->store('pending', $disk);

        if (! $pendingPath) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal diunggah. Silakan coba lagi.']);
        }

        $photoHash = hash_file('sha256', $photo->getRealPath());

        try {
            $check = $this->duplicates->check($reporter, $facility, $description, $photoHash);
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($pendingPath);
            throw $exception;
        }

        if ($check->isConfirmed()) {
            Storage::disk($disk)->delete($pendingPath);

            return new CreateReportResult(
                outcome: 'duplicate_confirmed',
                parent: $check->matchedReport ?? $check->candidates->first(),
                check: $check,
                candidates: $check->candidates,
                message: 'Laporan ini terdeteksi sebagai duplikat dari laporan yang sudah ada.',
            );
        }

        if ($check->isSuspected()) {
            $token = Str::random(48);
            session()->put('pending_report_'.$token, [
                'user_id' => $reporter->id,
                'expires_at' => now()->addMinutes((int) config('smart_campus.duplicate.pending_token_ttl_minutes', 60))->timestamp,
                'facility_id' => $facility->id,
                'location_detail' => $locationDetail,
                'description' => $description,
                'photo_path' => $pendingPath,
                'photo_sha256' => $photoHash,
                'idempotency_key' => $idempotencyKey,
                'check_id' => $check->checkId,
                'candidate_ids' => $check->candidateIds,
                'matched_report_id' => $check->matchedReport?->id,
                'ai_check_status' => StatusCekAI::Selesai->value,
            ]);

            return new CreateReportResult(
                outcome: 'duplicate_suspected',
                parent: $check->matchedReport,
                check: $check,
                pendingToken: $token,
                candidates: $check->candidates,
                message: 'Kami menemukan laporan yang mirip. Pilih tindakan yang sesuai.',
            );
        }

        $report = $this->persist(
            reporter: $reporter,
            facility: $facility,
            locationDetail: $locationDetail,
            description: $description,
            pendingPath: $pendingPath,
            photoHash: $photoHash,
            idempotencyKey: $idempotencyKey,
            checkId: $check->checkId,
            candidateIds: $check->candidateIds,
            aiStatus: $this->duplicates->aiStatusFor($check),
        );

        return CreateReportResult::saved($report, $check);
    }

    public function confirmPending(User $user, string $token, string $action, ?int $parentId = null): CreateReportResult
    {
        $key = 'pending_report_'.$token;
        $payload = session()->get($key);

        if (! is_array($payload) || ($payload['user_id'] ?? null) !== $user->id) {
            throw ValidationException::withMessages(['token' => 'Sesi pemeriksaan duplikat tidak valid atau sudah kedaluwarsa.']);
        }

        if (($payload['expires_at'] ?? 0) < now()->timestamp) {
            session()->forget($key);
            Storage::disk(config('filesystems.default'))->delete($payload['photo_path'] ?? '');

            throw ValidationException::withMessages(['token' => 'Pemeriksaan duplikat sudah kedaluwarsa. Silakan buat laporan ulang.']);
        }

        $parent = $payload['matched_report_id'] ? Report::find($payload['matched_report_id']) : null;

        if ($action === 'link') {
            $target = $parentId ? Report::find($parentId) : $parent;
            if (! $target) {
                throw ValidationException::withMessages(['parent_id' => 'Laporan induk tidak ditemukan.']);
            }

            $this->addSupporter($target, $user, 'Bergabung dari hasil pemeriksaan duplikat.');
            session()->forget($key);
            Storage::disk(config('filesystems.default'))->delete($payload['photo_path']);

            return new CreateReportResult(
                outcome: 'linked',
                parent: $target,
                message: 'Anda tercatat sebagai pendukung laporan induk.',
            );
        }

        if ($action !== 'keep') {
            throw ValidationException::withMessages(['action' => 'Pilihan tindakan tidak sah.']);
        }

        $facility = Facility::findOrFail($payload['facility_id']);
        $report = $this->persist(
            reporter: $user,
            facility: $facility,
            locationDetail: $payload['location_detail'],
            description: $payload['description'],
            pendingPath: $payload['photo_path'],
            photoHash: $payload['photo_sha256'],
            idempotencyKey: $payload['idempotency_key'],
            checkId: $payload['check_id'] ?? null,
            candidateIds: $payload['candidate_ids'] ?? [],
            aiStatus: StatusCekAI::tryFrom($payload['ai_check_status'] ?? 'selesai') ?? StatusCekAI::Selesai,
            needsReview: true,
            suspectedParentId: $parent?->id ?? ($payload['matched_report_id'] ?? null),
        );

        session()->forget($key);

        return CreateReportResult::saved($report, new DuplicateCheckResult(
            decision: HasilCek::DUPLIKAT_DUGAAN,
            candidates: collect(),
            reason: 'Pelapor memilih tetap mengirim; laporan ditandai perlu tinjauan.',
        ));
    }

    /**
     * Menyimpan laporan dalam transaksi dengan kunci per fasilitas (aman balapan).
     */
    private function persist(
        User $reporter,
        Facility $facility,
        string $locationDetail,
        string $description,
        string $pendingPath,
        string $photoHash,
        string $idempotencyKey,
        ?int $checkId,
        array $candidateIds,
        StatusCekAI $aiStatus,
        bool $needsReview = false,
        ?int $suspectedParentId = null,
    ): Report {
        $disk = config('filesystems.default');

        return DB::transaction(function () use (
            $reporter,
            $facility,
            $locationDetail,
            $description,
            $pendingPath,
            $photoHash,
            $idempotencyKey,
            $checkId,
            $candidateIds,
            $aiStatus,
            $needsReview,
            $suspectedParentId,
            $disk,
        ) {
            // Kunci per fasilitas. Di PostgreSQL memakai pg_advisory_xact_lock; SQLite
            // menserialisasi penulisan sehingga lock baris ini tetap menjaga konsistensi.
            Facility::whereKey($facility->id)->lockForUpdate()->first();

            $currentIds = Report::query()
                ->active()
                ->forFacility($facility->id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $newIds = array_values(array_diff($currentIds, array_map('intval', $candidateIds)));

            if ($newIds !== [] && ! $needsReview) {
                // Ada laporan baru sejak snapshot pemeriksaan: simpan dengan tanda tinjauan
                // dan laporan baru terbaru sebagai calon induk. Sarpras yang memutuskan.
                $needsReview = true;
                $suspectedParentId = max($newIds);
            }

            $extension = pathinfo($pendingPath, PATHINFO_EXTENSION) ?: 'jpg';
            $finalPath = 'reports/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;

            if (! Storage::disk($disk)->move($pendingPath, $finalPath)) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal dipindahkan ke penyimpanan laporan.']);
            }

            $ticketNo = $this->nextTicketNumber();
            $report = Report::create([
                'ticket_no' => $ticketNo,
                'reporter_id' => $reporter->id,
                'facility_id' => $facility->id,
                'priority_id' => null,
                'location_detail' => $locationDetail,
                'description' => $description,
                'photo_path' => $finalPath,
                'photo_sha256' => $photoHash,
                'status' => StatusLaporan::Pending,
                'idempotency_key' => $idempotencyKey,
                'ai_check_status' => $aiStatus,
                'ai_retry_count' => 0,
                'needs_review' => $needsReview,
                'suspected_parent_id' => $suspectedParentId,
            ]);

            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => null,
                'to_status' => StatusLaporan::Pending,
                'changed_by' => $reporter->id,
                'note' => $needsReview
                    ? 'Laporan dibuat dan ditandai perlu tinjauan duplikat.'
                    : 'Laporan dibuat.',
                'created_at' => now(),
            ]);

            if ($checkId) {
                $this->duplicates->linkCheckToReport($checkId, $report);
            }

            $this->notifications->create(
                $reporter,
                'report_created',
                "Laporan {$report->ticket_no} berhasil dibuat",
                'Laporan Anda sudah masuk antrean Petugas Sarpras. Pantau progres melalui halaman detail laporan.',
                $report,
                status: 'sent',
            );

            $sarprasBody = $needsReview
                ? "Laporan {$report->ticket_no} masuk dan bertanda PERLU TINJAUAN karena diduga duplikat."
                : "Laporan baru {$report->ticket_no} masuk pada fasilitas {$facility->shortLabel()}.";

            $this->notifications->toRole(
                RoleNama::Sarpras,
                $needsReview ? 'report_needs_review' : 'report_new',
                $needsReview ? 'Laporan perlu ditinjau' : 'Laporan baru masuk',
                $sarprasBody,
                $report,
            );

            return $report->fresh(['facility.location', 'reporter', 'priority']);
        });
    }

    private function nextTicketNumber(): string
    {
        $next = (int) (Report::max('id') ?? 0) + 1;
        $year = now()->format('Y');

        do {
            $ticket = 'LPR-'.$year.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $next++;
        } while (Report::where('ticket_no', $ticket)->exists());

        return $ticket;
    }

    public function addSupporter(Report $report, User $user, ?string $note = null): bool
    {
        return DB::transaction(function () use ($report, $user, $note) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isActive()) {
                throw ValidationException::withMessages([
                    'support' => 'Laporan induk sudah '.$locked->status->label().'. Silakan buat laporan baru bila kerusakan masih terjadi.',
                ]);
            }

            if ($locked->reporter_id === $user->id) {
                throw ValidationException::withMessages([
                    'support' => 'Anda adalah pelapor asli laporan ini.',
                ]);
            }

            $supporter = ReportSupporter::firstOrCreate(
                ['report_id' => $locked->id, 'user_id' => $user->id],
                ['note' => $note ? Str::limit($note, 500, '') : null, 'created_at' => now()],
            );

            if ($supporter->wasRecentlyCreated) {
                $this->notifications->create(
                    $locked->reporter,
                    'new_supporter',
                    "Pendukung baru pada {$locked->ticket_no}",
                    "{$user->name} juga mengalami kerusakan ini dan menjadi pendukung laporan Anda.",
                    $locked,
                    status: 'sent',
                );
            }

            return $supporter->wasRecentlyCreated;
        });
    }

    public function assignPriority(Report $report, Priority $priority, User $actor): void
    {
        DB::transaction(function () use ($report, $priority, $actor) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StatusLaporan::Pending) {
                throw ValidationException::withMessages([
                    'priority_id' => 'Prioritas hanya dapat ditetapkan saat laporan berstatus Pending.',
                ]);
            }

            $locked->update(['priority_id' => $priority->id]);

            ReportStatusLog::create([
                'report_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => $actor->id,
                'note' => 'Prioritas ditetapkan: '.$priority->name.'.',
                'created_at' => now(),
            ]);

            $this->notifications->create(
                $locked->reporter_id,
                'priority_assigned',
                "Prioritas {$locked->ticket_no} ditetapkan",
                "Petugas Sarpras menetapkan prioritas {$priority->name} untuk laporan Anda.",
                $locked,
                status: 'sent',
            );
        });
    }

    public function updateStatus(Report $report, StatusLaporan $next, User $actor, ?string $note = null): Report
    {
        return DB::transaction(function () use ($report, $next, $actor, $note) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($next === StatusLaporan::Digabung) {
                throw ValidationException::withMessages([
                    'status' => 'Status Digabung hanya dapat dicapai melalui peninjauan duplikat.',
                ]);
            }

            if ($locked->status === StatusLaporan::Selesai && $next === StatusLaporan::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Status Closed ditetapkan otomatis setelah pelapor asli mengirim feedback.',
                ]);
            }

            if (! $locked->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "Perubahan status dari {$locked->status->label()} ke {$next->label()} tidak sah.",
                ]);
            }

            if ($next === StatusLaporan::Diproses) {
                if ($locked->needs_review) {
                    throw ValidationException::withMessages([
                        'status' => 'Tinjau dugaan duplikat terlebih dahulu sebelum memproses laporan.',
                    ]);
                }
                if ($locked->priority_id === null) {
                    throw ValidationException::withMessages([
                        'status' => 'Tetapkan prioritas terlebih dahulu sebelum memproses laporan.',
                    ]);
                }
            }

            $from = $locked->status;
            $attributes = ['status' => $next];
            if ($next === StatusLaporan::Selesai) {
                $attributes['completed_at'] = now();
            }
            $locked->update($attributes);

            ReportStatusLog::create([
                'report_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $next,
                'changed_by' => $actor->id,
                'note' => $note ? Str::limit($note, 1000, '') : null,
                'created_at' => now(),
            ]);

            $this->notifications->notifyStatusChanged($locked, $from, $next, $actor);

            return $locked->fresh(['facility.location', 'reporter', 'priority']);
        });
    }

    public function mergeDuplicate(Report $report, User $actor, ?string $note = null): Report
    {
        return DB::transaction(function () use ($report, $actor, $note) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $locked->needs_review || ! $locked->suspected_parent_id) {
                throw ValidationException::withMessages([
                    'review' => 'Laporan ini tidak sedang menunggu tinjauan duplikat.',
                ]);
            }

            $parent = Report::whereKey($locked->suspected_parent_id)->lockForUpdate()->first();
            if (! $parent || ! $parent->status->isActive()) {
                throw ValidationException::withMessages([
                    'review' => 'Laporan induk sudah tidak aktif. Opsi Gabungkan dinonaktifkan.',
                ]);
            }

            if ($locked->status !== StatusLaporan::Pending) {
                throw ValidationException::withMessages([
                    'review' => 'Hanya laporan berstatus Pending yang dapat digabungkan.',
                ]);
            }

            $locked->update([
                'status' => StatusLaporan::Digabung,
                'parent_id' => $parent->id,
                'needs_review' => false,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            if ($parent->reporter_id !== $locked->reporter_id) {
                ReportSupporter::firstOrCreate(
                    ['report_id' => $parent->id, 'user_id' => $locked->reporter_id],
                    ['note' => "Pelapor laporan {$locked->ticket_no} yang digabung.", 'created_at' => now()],
                );
            }

            ReportStatusLog::create([
                'report_id' => $locked->id,
                'from_status' => StatusLaporan::Pending,
                'to_status' => StatusLaporan::Digabung,
                'changed_by' => $actor->id,
                'note' => $note ? Str::limit($note, 1000, '') : "Digabung ke laporan induk {$parent->ticket_no}.",
                'created_at' => now(),
            ]);

            $this->notifications->create(
                $locked->reporter_id,
                'report_merged',
                "Laporan {$locked->ticket_no} digabung",
                "Laporan Anda ditautkan ke laporan induk {$parent->ticket_no}. Anda tercatat sebagai pendukung dan tetap menerima notifikasi progres.",
                $locked,
                status: 'sent',
            );

            $this->notifications->create(
                $parent->reporter_id,
                'duplicate_merged_into_you',
                "Pendukung baru pada {$parent->ticket_no}",
                "Laporan {$locked->ticket_no} digabung ke laporan Anda. Jumlah pendukung bertambah.",
                $parent,
                status: 'sent',
            );

            return $locked->fresh(['parent', 'facility.location', 'reporter']);
        });
    }

    public function rejectDuplicate(Report $report, User $actor, ?string $note = null): Report
    {
        return DB::transaction(function () use ($report, $actor, $note) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $locked->needs_review) {
                throw ValidationException::withMessages([
                    'review' => 'Laporan ini tidak sedang menunggu tinjauan duplikat.',
                ]);
            }

            $locked->update([
                'needs_review' => false,
                'suspected_parent_id' => null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            ReportStatusLog::create([
                'report_id' => $locked->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'changed_by' => $actor->id,
                'note' => $note ? Str::limit($note, 1000, '') : 'Dinyatakan bukan duplikat oleh Petugas Sarpras.',
                'created_at' => now(),
            ]);

            $this->notifications->create(
                $locked->reporter_id,
                'duplicate_rejected',
                "Laporan {$locked->ticket_no} bukan duplikat",
                'Petugas Sarpras menyatakan laporan Anda bukan duplikat. Laporan lanjut diproses seperti biasa.',
                $locked,
                status: 'sent',
            );

            return $locked->fresh(['facility.location', 'reporter']);
        });
    }

    public function submitFeedback(Report $report, User $user, int $rating, ?string $review = null): Feedback
    {
        return DB::transaction(function () use ($report, $user, $rating, $review) {
            $locked = Report::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($locked->reporter_id !== $user->id) {
                throw ValidationException::withMessages([
                    'feedback' => 'Hanya pelapor asli yang dapat memberi feedback.',
                ]);
            }

            if ($locked->status !== StatusLaporan::Selesai) {
                throw ValidationException::withMessages([
                    'feedback' => 'Feedback hanya dapat dikirim saat laporan berstatus Selesai.',
                ]);
            }

            if ($locked->feedback()->exists()) {
                throw ValidationException::withMessages([
                    'feedback' => 'Feedback untuk laporan ini sudah pernah dikirim.',
                ]);
            }

            $feedback = Feedback::create([
                'report_id' => $locked->id,
                'user_id' => $user->id,
                'rating' => $rating,
                'review' => $review ? Str::limit($review, 2000, '') : null,
                'created_at' => now(),
            ]);

            $locked->update(['status' => StatusLaporan::Closed]);

            ReportStatusLog::create([
                'report_id' => $locked->id,
                'from_status' => StatusLaporan::Selesai,
                'to_status' => StatusLaporan::Closed,
                'changed_by' => $user->id,
                'note' => "Feedback diterima dengan rating {$rating}/5.",
                'created_at' => now(),
            ]);

            $this->notifications->create(
                $locked->reporter_id,
                'report_closed',
                "Laporan {$locked->ticket_no} ditutup",
                'Terima kasih, feedback Anda sudah tersimpan dan laporan ditutup.',
                $locked,
                status: 'sent',
            );

            return $feedback;
        });
    }

    public function recheckFailedChecks(int $limit = 5): array
    {
        $reports = Report::query()
            ->with(['facility.location', 'reporter'])
            ->where('status', StatusLaporan::Pending)
            ->where('ai_check_status', StatusCekAI::Gagal)
            ->where('ai_retry_count', '<', 3)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $rechecked = 0;
        $flagged = 0;

        foreach ($reports as $report) {
            if ($report->status !== StatusLaporan::Pending) {
                continue;
            }

            $check = $this->duplicates->check(
                reporter: $report->reporter,
                facility: $report->facility,
                description: $report->description,
                photoHash: $report->photo_sha256,
                excludeReportId: $report->id,
            );

            $needsReview = $check->isSuspected() || $check->isConfirmed();
            $report->update([
                'ai_check_status' => $check->decision === HasilCek::CEK_AI_GAGAL
                    ? StatusCekAI::Gagal
                    : StatusCekAI::Selesai,
                'ai_retry_count' => $report->ai_retry_count + 1,
                'needs_review' => $needsReview,
                'suspected_parent_id' => $needsReview ? ($check->matchedReport?->id ?? $report->suspected_parent_id) : $report->suspected_parent_id,
            ]);

            if ($needsReview) {
                $flagged++;
                $this->notifications->toRole(
                    RoleNama::Sarpras,
                    'report_needs_review',
                    'Cek ulang AI menemukan dugaan duplikat',
                    "Laporan {$report->ticket_no} perlu ditinjau setelah cek ulang AI.",
                    $report,
                );
            }

            $rechecked++;
        }

        return ['rechecked' => $rechecked, 'flagged' => $flagged];
    }

    public function cleanupPendingPhotos(): int
    {
        $disk = Storage::disk(config('filesystems.default'));
        $deleted = 0;

        foreach ($disk->files('pending') as $file) {
            try {
                if ($disk->lastModified($file) < now()->subDay()->timestamp) {
                    $disk->delete($file);
                    $deleted++;
                }
            } catch (Throwable) {
                // Abaikan berkas yang gagal dibaca agar cron tetap selesai.
            }
        }

        return $deleted;
    }
}
