<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->canAccessLocation($booking->location_id);
    }

    public function createForRoom(User $user, Room $room): bool
    {
        return $user->canAccessLocation($room->location_id);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->canAccessLocation($booking->location_id);
    }
}
