<?php

namespace App\Services;

use App\Enums\HasilCek;
use App\Enums\StatusCekAI;
use App\Models\DuplicateCheck;
use App\Models\Facility;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class DuplicateDetectionService
{
    public function __construct(private readonly GeminiClient $gemini)
    {
    }

    /**
     * Pemeriksaan duplikat sepenuhnya memakai Gemini berdasarkan kemiripan makna
     * (parafrase), bukan kemiripan foto atau kesamaan akun pelapor.
     */
    public function check(
        User $reporter,
        Facility $facility,
        string $description,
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
            (string) $excludeReportId,
        ]));

        if ($candidates->isEmpty()) {
            return $this->finish(
                result: new DuplicateCheckResult(
                    decision: HasilCek::UNIK,
                    candidates: $candidates,
                    candidateIds: [],
                    confidence: 0.0,
                    reason: 'Belum ada laporan aktif pada fasilitas ini.',
                    model: null,
                    latencyMs: $this->elapsed($started),
                    requestHash: $requestHash,
                ),
                reporter: $reporter,
                facility: $facility,
                excludeReportId: $excludeReportId,
            );
        }

        try {
            $ai = $this->gemini->assess($facility->fullLabel(), $description, $candidates);
            $mapped = $this->applyThreshold($ai, $candidates);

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
     * Gemini menentukan duplikat berdasarkan makna laporan. Keputusan "possible_duplicate"
     * tetap dianggap duplikat bila keyakinan model memenuhi ambang, sehingga parafrase
     * laporan yang sama tidak membuat tiket baru.
     *
     * @return array{decision:HasilCek, matched_report:?Report, confidence:float, reason:string, ai_error:?string}
     */
    private function applyThreshold(array $ai, $candidates): array
    {
        $confidence = max(0.0, min(1.0, (float) $ai['confidence']));
        $reason = trim((string) $ai['reason']);
        $threshold = (float) config('smart_campus.duplicate.threshold_confirmed', 0.7);

        if ($ai['decision'] === 'unique') {
            return [
                'decision' => HasilCek::UNIK,
                'matched_report' => null,
                'confidence' => $confidence,
                'reason' => $reason !== '' ? $reason : 'Laporan dinilai berbeda oleh AI.',
                'ai_error' => null,
            ];
        }

        $matchedId = $ai['matched_report_id'];
        $matched = $matchedId ? $candidates->firstWhere('id', (int) $matchedId) : null;

        if (! $matched) {
            return [
                'decision' => HasilCek::UNIK,
                'matched_report' => null,
                'confidence' => 0.0,
                'reason' => 'Keluaran AI tidak menunjuk laporan kandidat yang sah, laporan dianggap unik.',
                'ai_error' => 'Keluaran Gemini menyebut id yang bukan kandidat; keluaran diabaikan.',
            ];
        }

        if ($confidence < $threshold) {
            return [
                'decision' => HasilCek::UNIK,
                'matched_report' => null,
                'confidence' => $confidence,
                'reason' => $reason !== '' ? $reason : 'Kemiripan di bawah ambang duplikat.',
                'ai_error' => null,
            ];
        }

        return [
            'decision' => HasilCek::DUPLIKAT_TERKONFIRMASI,
            'matched_report' => $matched,
            'confidence' => $confidence,
            'reason' => $reason !== '' ? $reason : 'AI menilai laporan ini membahas kerusakan yang sama.',
            'ai_error' => null,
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
            isCached: false,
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
