<?php

namespace App\Policies;

use App\Domain\Billing\Models\Folio;
use App\Models\User;

class FolioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('folios.view_any');
    }

    public function view(User $user, Folio $folio): bool
    {
        if ($user->can('folios.view_any')) {
            return true;
        }

        return $user->can('folios.view_own') && $folio->guest?->user_id === $user->id;
    }

    public function charge(User $user, Folio $folio): bool
    {
        return $user->can('folios.charge');
    }

    public function voidItem(User $user, Folio $folio): bool
    {
        return $user->can('folios.void_item');
    }

    public function applyDiscount(User $user, Folio $folio): bool
    {
        return $user->can('folios.discount');
    }

    public function transfer(User $user, Folio $folio): bool
    {
        return $user->can('folios.transfer');
    }

    public function pay(User $user, Folio $folio): bool
    {
        if ($user->can('folios.view_any')) {
            return true;
        }

        return $user->can('payments.create') && $folio->guest?->user_id === $user->id;
    }
}
