<?php

namespace App\Policies;

use App\Domain\Housekeeping\Models\HousekeepingTask;
use App\Models\User;

class HousekeepingTaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('housekeeping.view');
    }

    public function create(User $user): bool
    {
        return $user->can('housekeeping.view') || $user->hasRole('guest');
    }

    public function update(User $user, HousekeepingTask $task): bool
    {
        return $user->can('housekeeping.update');
    }
}
