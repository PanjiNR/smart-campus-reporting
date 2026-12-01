<?php

namespace App\Policies;

use App\Enums\StatusLaporan;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Report $report): bool
    {
        if ($user->isSarpras() || $user->isSuperadmin()) {
            return true;
        }

        if ($report->reporter_id === $user->id) {
            return true;
        }

        return $user->supports($report);
    }

    public function create(User $user): bool
    {
        return $user->isPelapor();
    }

    public function update(User $user, Report $report): bool
    {
        return $user->isSarpras();
    }

    public function support(User $user, Report $report): bool
    {
        return $user->isPelapor()
            && $report->status->isActive()
            && $report->reporter_id !== $user->id
            && ! $user->supports($report);
    }

    public function feedback(User $user, Report $report): bool
    {
        return $user->isPelapor()
            && $report->reporter_id === $user->id
            && $report->status === StatusLaporan::Selesai
            && ! $report->feedback()->exists();
    }
}
