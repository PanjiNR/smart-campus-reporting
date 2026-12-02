<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'report_id',
        'type',
        'title',
        'body',
        'status',
        'attempts',
        'last_error',
        'next_retry_at',
        'sent_at',
        'read_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'next_retry_at' => 'datetime',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
