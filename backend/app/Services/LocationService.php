<?php

namespace App\Services;

use App\Models\Location;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LocationService
{
    /**
     * List locations visible to the authenticated user.
     *
     * @return LengthAwarePaginator<int, Location>
     */
    public function listForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $query = Location::query()->orderBy('name');

        if ($user->isStaff()) {
            $query->whereKey($user->location_id);
        }

        return $query->paginate($perPage);
    }
}
