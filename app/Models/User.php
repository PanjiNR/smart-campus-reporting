<?php

namespace App\Models;

use App\Enums\RoleNama;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'role_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function supportedReports(): HasMany
    {
        return $this->hasMany(ReportSupporter::class, 'user_id');
    }

    public function reportSubscriptions(): HasMany
    {
        return $this->hasMany(ReportSubscription::class, 'user_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function duplicateChecks(): HasMany
    {
        return $this->hasMany(DuplicateCheck::class, 'user_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReportStatusLog::class, 'changed_by');
    }

    public function feedbackGiven(): HasMany
    {
        return $this->hasMany(Feedback::class, 'user_id');
    }

    public function roleName(): ?string
    {
        if ($this->relationLoaded('role')) {
            return $this->role?->name;
        }

        return Role::nameForId($this->role_id);
    }

    public function roleEnum(): ?RoleNama
    {
        $name = $this->roleName();

        return $name ? RoleNama::tryFrom($name) : null;
    }

    public function hasRole(RoleNama|string $role): bool
    {
        $target = $role instanceof RoleNama ? $role->value : $role;

        return $this->roleName() === $target;
    }

    public function isPelapor(): bool
    {
        return $this->hasRole(RoleNama::Pelapor);
    }

    public function isSarpras(): bool
    {
        return $this->hasRole(RoleNama::Sarpras);
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole(RoleNama::Superadmin);
    }

    public function supports(Report $report): bool
    {
        return $this->supportedReports()->where('report_id', $report->id)->exists();
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return strtoupper(collect($words)->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode(''));
    }
}
