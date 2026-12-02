<?php

namespace App\Services;

use App\Enums\HasilCek;
use App\Models\Report;
use Illuminate\Support\Collection;

class DuplicateCheckResult
{
    /**
     * @param  Collection<int, Report>  $candidates
     * @param  list<int>  $candidateIds
     */
    public function __construct(
        public readonly HasilCek $decision,
        public readonly Collection $candidates,
        public readonly array $candidateIds = [],
        public readonly ?Report $matchedReport = null,
        public readonly float $confidence = 0.0,
        public readonly ?string $reason = null,
        public readonly ?string $model = null,
        public readonly int $latencyMs = 0,
        public readonly ?string $aiError = null,
        public readonly ?int $checkId = null,
        public readonly bool $isCached = false,
        public readonly string $requestHash = '',
    ) {
    }

    public function isConfirmed(): bool
    {
        return $this->decision === HasilCek::DUPLIKAT_TERKONFIRMASI;
    }

    public function isSuspected(): bool
    {
        return $this->decision === HasilCek::DUPLIKAT_DUGAAN;
    }

    public function aiSkipped(): bool
    {
        return $this->candidates->isEmpty();
    }

    public function summary(): array
    {
        return [
            'decision' => $this->decision->value,
            'confidence' => $this->confidence,
            'reason' => $this->reason,
            'matched_report_id' => $this->matchedReport?->id,
            'candidate_ids' => $this->candidateIds,
            'check_id' => $this->checkId,
        ];
    }
}
