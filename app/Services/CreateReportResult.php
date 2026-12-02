<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Support\Collection;

class CreateReportResult
{
    /**
     * @param  Collection<int, Report>|null  $candidates
     */
    public function __construct(
        public readonly string $outcome,
        public readonly ?Report $report = null,
        public readonly ?Report $parent = null,
        public readonly ?DuplicateCheckResult $check = null,
        public readonly ?string $pendingToken = null,
        public readonly ?Collection $candidates = null,
        public readonly ?string $message = null,
    ) {
    }

    public static function saved(Report $report, DuplicateCheckResult $check): self
    {
        return new self(
            outcome: 'saved',
            report: $report,
            check: $check,
            message: 'Laporan berhasil dibuat.',
        );
    }

    public static function idempotent(Report $report): self
    {
        return new self(
            outcome: 'idempotent',
            report: $report,
            message: 'Pengiriman ulang terdeteksi. Menampilkan laporan yang sudah tersimpan.',
        );
    }

    public function isSaved(): bool
    {
        return in_array($this->outcome, ['saved', 'idempotent', 'linked'], true);
    }
}
