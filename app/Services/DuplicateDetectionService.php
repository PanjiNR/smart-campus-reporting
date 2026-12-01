<?php

namespace App\Services;

use App\Enums\HasilCek;
use App\Enums\StatusCekAI;
use App\Enums\StatusLaporan;
use App\Models\DuplicateCheck;
use App\Models\Facility;
use App\Models\Report;
use App\Models\ReportSupporter;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Throwable;

class DuplicateDetectionService
{
    public function __construct(private readonly GeminiClient $gemini)
    {
    }

    /**
     * Pemeriksaan berlapis: kandidat -> duplikat pasti -> cache -> Gemini -> validasi ambang.
     */
    public function check(
        User $reporter,
        Facility $facility,
        string $description,
        string $photoHash,
        ?int $excludeReportId = null,
    ): DuplicateCheckResult {
        $started = microtime(true);
        $maxCandidates = max(1, (int) config('smart_campus.duplicate.max_candidates', 10));

        $candidates = Report::query()
            ->with(['facility.location', 'priority'])
            ->active()
            ->forFacility($facility->id)
            ->when($excludeReportId, fn ($query) => $query->whereKeyNot($excludeReportId))
            ->latest('id')
            ->limit($maxCandidates)
            ->get();

        $candidateIds = $candidates->pluck('id')->map(fn ($id) => (int) $id)->all();
        $requestHash = hash('sha256', implode('|', [
            $reporter->id,
            $facility->id,
            $description,
            $photoHash,
        ]));

        if ($candidates->isEmpty()) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::UNIK,
                    candidates: $candidates,
                    candidateIds: [],
                    confidence: 0.0,
                    reason: 'Tidak ada laporan aktif pada fasilitas ini.',
                    model: null,
                    latencyMs: $this->elapsed($started),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }

        // Lapisan duplikat pasti 1: foto dengan SHA-256 identik.
        $exactPhoto = $candidates->first(fn (Report $report) => hash_equals((string) $report->photo_sha256, $photoHash));
        if ($exactPhoto) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::DUPLIKAT_TERKONFIRMASI,
                    candidates: $candidates,
                    candidateIds: $candidateIds,
                    matchedReport: $exactPhoto,
                    confidence: 1.0,
                    reason: 'Foto identik dengan laporan aktif pada fasilitas yang sama.',
                    model: 'deterministic-photo-hash',
                    latencyMs: $this->elapsed($started),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }

        // Lapisan duplikat pasti 2: pelapor yang sama sudah punya laporan aktif / menjadi pendukung.
        $ownReport = Report::query()
            ->active()
            ->forFacility($facility->id)
            ->where('reporter_id', $reporter->id)
            ->when($excludeReportId, fn ($query) => $query->whereKeyNot($excludeReportId))
            ->latest('id')
            ->first();

        if ($ownReport) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::DUPLIKAT_TERKONFIRMASI,
                    candidates: $candidates,
                    candidateIds: $candidateIds,
                    matchedReport: $ownReport,
                    confidence: 1.0,
                    reason: 'Anda sudah memiliki laporan aktif pada fasilitas ini.',
                    model: 'deterministic-same-reporter',
                    latencyMs: $this->elapsed($started),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }

        $supportedReport = ReportSupporter::query()
            ->where('user_id', $reporter->id)
            ->whereHas('report', function ($query) use ($facility, $excludeReportId) {
                $query->active()->forFacility($facility->id)
                    ->when($excludeReportId, fn ($inner) => $inner->whereKeyNot($excludeReportId));
            })
            ->with('report')
            ->latest('id')
            ->first();

        if ($supportedReport?->report) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::DUPLIKAT_TERKONFIRMASI,
                    candidates: $candidates,
                    candidateIds: $candidateIds,
                    matchedReport: $supportedReport->report,
                    confidence: 1.0,
                    reason: 'Anda sudah menjadi pendukung laporan aktif pada fasilitas ini.',
                    model: 'deterministic-existing-supporter',
                    latencyMs: $this->elapsed($started),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }

        // Cache hasil 10 menit untuk mencegah panggilan AI berulang pada pengiriman yang sama.
        $cacheMinutes = max(0, (int) config('smart_campus.duplicate.cache_minutes', 10));
        $cached = null;
        if ($cacheMinutes > 0) {
            $cached = DuplicateCheck::query()
                ->where('request_hash', $requestHash)
                ->where('created_at', '>=', now()->subMinutes($cacheMinutes))
                ->when($excludeReportId, fn ($query) => $query->where(fn ($inner) => $inner->whereNull('report_id')->orWhere('report_id', '!=', $excludeReportId)))
                ->latest('id')
                ->first();
        }

        if ($cached) {
            $matched = $cached->matched_report_id
                ? $candidates->firstWhere('id', (int) $cached->matched_report_id)
                : null;

            return new DuplicateCheckResult(
                decision: $cached->decision,
                candidates: $candidates,
                candidateIds: $candidateIds,
                matchedReport: $matched,
                confidence: (float) $cached->confidence,
                reason: 'Hasil cache 10 menit: '.($cached->reason ?? '-'),
                model: $cached->model,
                latencyMs: $this->elapsed($started),
                aiError: $cached->ai_error,
                checkId: $cached->id,
                isCached: true,
                requestHash: $requestHash,
            );
        }

        // Gemini hanya menerima nama fasilitas + deskripsi; tanpa nama/email/username pelapor.
        $facilityLabel = $facility->fullLabel();

        try {
            $ai = $this->gemini->assess($facilityLabel, $description, $candidates);
            $mapped = $this->applyThresholds($ai, $candidates);

            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: $mapped['decision'],
                    candidates: $candidates,
                    candidateIds: $candidateIds,
                    matchedReport: $mapped['matched_report'],
                    confidence: $mapped['confidence'],
                    reason: $mapped['reason'],
                    model: $ai['model'],
                    latencyMs: $ai['latency_ms'],
                    aiError: $mapped['ai_error'],
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        } catch (Throwable $exception) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::CEK_AI_GAGAL,
                    candidates: $candidates,
                    candidateIds: $candidateIds,
                    confidence: 0.0,
                    reason: 'Pemeriksaan AI gagal. Laporan tetap disimpan dan akan dicek ulang terjadwal.',
                    model: (string) config('smart_campus.gemini.model'),
                    latencyMs: $this->elapsed($started),
                    aiError: Str::limit($exception->getMessage(), 1000),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }
    }

    /**
     * @param  Collection<int, Report>  $candidates
     * @return array{decision:HasilCek, matched_report:?Report, confidence:float, reason:string, ai_error:?string}
     */
    private function applyThresholds(array $ai, Collection $candidates): array
    {
        $confidence = max(0.0, min(1.0, (float) $ai['confidence']));
        $decision = HasilCek::UNIK;
        $matched = null;
        $aiError = null;
        $reason = trim((string) $ai['reason']);

        if ($ai['decision'] !== 'unique') {
            $matchedId = $ai['matched_report_id'];
            $matched = $matchedId ? $candidates->firstWhere('id', (int) $matchedId) : null;

            if (! $matched) {
                $aiError = 'Keluaran Gemini menyebut id yang bukan kandidat; keluaran diabaikan.';

                return [
                    'decision' => HasilCek::UNIK,
                    'matched_report' => null,
                    'confidence' => 0.0,
                    'reason' => 'Keluaran AI tidak valid, laporan dianggap unik.',
                    'ai_error' => $aiError,
                ];
            }
        }

        $confirmed = (float) config('smart_campus.duplicate.threshold_confirmed', 0.85);
        $suspected = (float) config('smart_campus.duplicate.threshold_suspected', 0.5);

        if ($ai['decision'] === 'duplicate' && $confidence >= $confirmed && $matched) {
            $decision = HasilCek::DUPLIKAT_TERKONFIRMASI;
        } elseif (in_array($ai['decision'], ['duplicate', 'possible_duplicate'], true) && $confidence >= $suspected && $matched) {
            $decision = HasilCek::DUPLIKAT_DUGAAN;
        }

        return [
            'decision' => $decision,
            'matched_report' => $matched,
            'confidence' => $confidence,
            'reason' => $reason !== '' ? $reason : 'Penilaian kemiripan oleh Gemini.',
            'ai_error' => $aiError,
        ];
    }

    private function finish(
        DuplicateCheckResult $result,
        User $reporter,
        Facility $facility,
        ?int $excludeReportId,
    ): DuplicateCheckResult {
        $check = DuplicateCheck::create([
            'user_id' => $reporter->id,
            'facility_id' => $facility->id,
            'report_id' => $excludeReportId,
            'matched_report_id' => $result->matchedReport?->id,
            'candidate_ids' => $result->candidateIds,
            'decision' => $result->decision,
            'confidence' => $result->confidence,
            'reason' => $result->reason,
            'model' => $result->model,
            'latency_ms' => $result->latencyMs,
            'request_hash' => $result->requestHash,
            'ai_error' => $result->aiError,
            'created_at' => now(),
        ]);

        return new DuplicateCheckResult(
            decision: $result->decision,
            candidates: $result->candidates,
            candidateIds: $result->candidateIds,
            matchedReport: $result->matchedReport,
            confidence: $result->confidence,
            reason: $result->reason,
            model: $result->model,
            latencyMs: $result->latencyMs,
            aiError: $result->aiError,
            checkId: $check->id,
            isCached: $result->isCached,
            requestHash: $result->requestHash,
        );
    }

    public function linkCheckToReport(int $checkId, Report $report): void
    {
        DuplicateCheck::whereKey($checkId)->update(['report_id' => $report->id]);
    }

    public function aiStatusFor(DuplicateCheckResult $result): StatusCekAI
    {
        if ($result->candidates->isEmpty()) {
            return StatusCekAI::Dilewati;
        }

        return $result->decision === HasilCek::CEK_AI_GAGAL
            ? StatusCekAI::Gagal
            : StatusCekAI::Selesai;
    }

    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
