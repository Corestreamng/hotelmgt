<?php

namespace App\Policies;

use App\Domain\Housekeeping\Models\MaintenanceTicket;
use App\Models\User;

class MaintenanceTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('maintenance.view');
    }

    public function create(User $user): bool
    {
        return $user->can('maintenance.create');
    }

    public function update(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->can('maintenance.resolve');
    }
}
