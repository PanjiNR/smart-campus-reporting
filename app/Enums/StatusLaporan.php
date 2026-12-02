<?php

namespace App\Enums;

enum StatusLaporan: string
{
    case Pending = 'pending';
    case Diproses = 'diproses';
    case Selesai = 'selesai';
    case Closed = 'closed';
    case Digabung = 'digabung';

    /**
     * Aturan state machine (P9): satu sumber kebenaran transisi status yang sah.
     *
     * @return list<self>
     */
    public function allowedNextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Diproses, self::Digabung],
            self::Diproses => [self::Selesai],
            self::Selesai => [self::Closed],
            self::Closed, self::Digabung => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNextStatuses(), true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Diproses], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Closed, self::Digabung], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
            self::Closed => 'Closed',
            self::Digabung => 'Digabung',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Diproses => 'bg-blue-100 text-blue-800 border-blue-200',
            self::Selesai => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Closed => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Digabung => 'bg-purple-100 text-purple-800 border-purple-200',
        };
    }
}
