<?php

namespace App\Policies;

use App\Domain\Billing\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function view(User $user, Receipt $receipt): bool
    {
        if ($user->can('receipts.view_any')) {
            return true;
        }

        return $user->can('receipts.view_own') && $receipt->booking?->guest?->user_id === $user->id;
    }

    public function reprint(User $user, Receipt $receipt): bool
    {
        return $user->can('receipts.reprint') || ($user->can('receipts.view_own') && $receipt->booking?->guest?->user_id === $user->id);
    }
}
