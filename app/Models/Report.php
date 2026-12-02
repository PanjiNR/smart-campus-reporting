<?php

namespace App\Models;

use App\Enums\StatusCekAI;
use App\Enums\StatusLaporan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Report extends Model
{
    /** @use HasFactory<\Database\Factories\ReportFactory> */
    use HasFactory;

    protected $fillable = [
        'ticket_no',
        'reporter_id',
        'facility_id',
        'priority_id',
        'location_detail',
        'description',
        'photo_path',
        'photo_sha256',
        'status',
        'idempotency_key',
        'ai_check_status',
        'ai_retry_count',
        'needs_review',
        'suspected_parent_id',
        'parent_id',
        'reviewed_by',
        'reviewed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusLaporan::class,
            'ai_check_status' => StatusCekAI::class,
            'needs_review' => 'boolean',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function supporters(): HasMany
    {
        return $this->hasMany(ReportSupporter::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ReportSubscription::class);
    }

    public function duplicateChecks(): HasMany
    {
        return $this->hasMany(DuplicateCheck::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReportStatusLog::class)->latest('id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function suspectedParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'suspected_parent_id');
    }

    public function mergedReports(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            StatusLaporan::Pending->value,
            StatusLaporan::Diproses->value,
        ]);
    }

    public function scopeNeedsReview($query)
    {
        return $query->where('needs_review', true);
    }

    public function scopeForFacility($query, int $facilityId)
    {
        return $query->where('facility_id', $facilityId);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isOwner(User $user): bool
    {
        return $this->reporter_id === $user->id;
    }

    public function photoUrl(): string
    {
        return route('reports.photo', $this);
    }

    public function photoExists(): bool
    {
        return $this->photo_path !== '' && Storage::disk(config('filesystems.default'))->exists($this->photo_path);
    }

    public function activeSupportersCount(): int
    {
        return $this->supporters()->count();
    }
}
