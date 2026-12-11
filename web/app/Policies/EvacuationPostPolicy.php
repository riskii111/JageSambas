<?php

namespace App\Policies;

use App\Models\EvacuationPost;
use App\Models\User;

class EvacuationPostPolicy
{
    public function manage(User $user, EvacuationPost $evacuationPost): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdminBpbd()) {
            return true;
        }

        return $user->isOperatorDesa()
            && (int) $user->village_id === (int) $evacuationPost->village_id;
    }
}
