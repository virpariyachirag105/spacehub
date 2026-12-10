<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomRate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RoomService
{
    public function __construct(private readonly PricingService $pricingService) {}

    /**
     * List rooms visible to the user, optionally filtered by location.
     *
     * @return LengthAwarePaginator<int, Room>
     */
    public function listForUser(User $user, ?int $locationId = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Room::query()
            ->with([
                'location',
                'rates' => static fn ($q) => $q->orderByDesc('effective_from'),
            ])
            ->orderBy('location_id')
            ->orderBy('name');

        if ($user->isStaff()) {
            $query->where('location_id', $user->location_id);
        } elseif ($locationId !== null) {
            $query->where('location_id', $locationId);
        }

        return $query->paginate($perPage);
    }

    /**
     * Create a room along with its initial effective-dated hourly rate.
     *
     * @param  array{location_id: int, name: string, floor: string, capacity: int, is_active?: bool, hourly_rate: int, effective_from: string}  $data
     */
    public function createRoom(array $data): Room
    {
        return DB::transaction(function () use ($data): Room {
            $room = Room::query()->create([
                'location_id' => $data['location_id'],
                'name' => $data['name'],
                'floor' => $data['floor'],
                'capacity' => $data['capacity'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->pricingService->addRate(
                $room,
                (int) $data['hourly_rate'],
                $data['effective_from'],
            );

            return $room->load([
                'location',
                'rates' => static fn ($q) => $q->orderByDesc('effective_from'),
            ]);
        });
    }

    /**
     * Update a room's attributes.
     *
     * @param  array{name?: string, floor?: string, capacity?: int, is_active?: bool}  $data
     */
    public function updateRoom(Room $room, array $data): Room
    {
        $room->update($data);

        return $room->load([
            'location',
            'rates' => static fn ($q) => $q->orderByDesc('effective_from'),
        ]);
    }

    public function addRate(Room $room, int $hourlyRateMinor, string $effectiveFromDate): RoomRate
    {
        return $this->pricingService->addRate($room, $hourlyRateMinor, $effectiveFromDate);
    }
}
