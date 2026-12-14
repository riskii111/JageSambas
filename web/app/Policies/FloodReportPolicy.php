<?php

namespace App\Policies;

use App\Models\FloodReport;
use App\Models\User;

class FloodReportPolicy
{
    public function viewPhoto(?User $user, FloodReport $floodReport): bool
    {
        if ($floodReport->status === FloodReport::STATUS_TERVERIFIKASI) {
            return true;
        }

        if (! $user || ! $user->is_active) {
            return false;
        }

        return $user->isAdminBpbd()
            || ($user->isOperatorDesa() && (int) $user->village_id === (int) $floodReport->village_id)
            || (int) $user->id === (int) $floodReport->user_id;
    }

    public function revise(User $user, FloodReport $floodReport): bool
    {
        return $user->is_active
            && (int) $user->id === (int) $floodReport->user_id
            && $floodReport->status === FloodReport::STATUS_PERBAIKAN;
    }

    public function delete(User $user, FloodReport $floodReport): bool
    {
        return $user->is_active
            && (int) $user->id === (int) $floodReport->user_id
            && in_array($floodReport->status, [
                FloodReport::STATUS_MENUNGGU,
                FloodReport::STATUS_PERBAIKAN,
                FloodReport::STATUS_DITOLAK,
            ], true);
    }

    public function verify(User $user, FloodReport $floodReport): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdminBpbd()) {
            return true;
        }

        return $user->isOperatorDesa()
            && (int) $user->village_id === (int) $floodReport->village_id;
    }
}
