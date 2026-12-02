<?php

namespace App\Models;

use App\Enums\HasilCek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuplicateCheck extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'facility_id',
        'report_id',
        'matched_report_id',
        'candidate_ids',
        'decision',
        'confidence',
        'reason',
        'model',
        'latency_ms',
        'request_hash',
        'ai_error',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'candidate_ids' => 'array',
            'decision' => HasilCek::class,
            'confidence' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function matchedReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'matched_report_id');
    }
}
