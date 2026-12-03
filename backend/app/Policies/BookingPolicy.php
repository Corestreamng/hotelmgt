<?php

namespace App\Policies;

use App\Domain\Reservations\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view_any') || $user->can('bookings.view_own');
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->can('bookings.view_any')) {
            return true;
        }

        return $user->can('bookings.view_own') && $booking->guest?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('bookings.create');
    }

    public function update(User $user, Booking $booking): bool
    {
        if ($user->can('bookings.manage')) {
            return true;
        }

        return $user->can('bookings.view_own') && $booking->guest?->user_id === $user->id;
    }

    public function checkIn(User $user, Booking $booking): bool
    {
        return $user->can('bookings.checkin');
    }

    public function checkOut(User $user, Booking $booking): bool
    {
        return $user->can('bookings.checkout');
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->can('bookings.manage')) {
            return true;
        }

        return $user->can('bookings.cancel') && $booking->guest?->user_id === $user->id;
    }
}
