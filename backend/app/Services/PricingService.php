<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomRate;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PricingService
{
    /**
     * Resolve the active room rate for a given room and local date.
     */
    public function resolveRateForDate(Room $room, CarbonInterface $localDate): RoomRate
    {
        $date = $localDate->toDateString();

        /** @var RoomRate|null $rate */
        $rate = RoomRate::query()
            ->where('room_id', $room->id)
            ->where('effective_from', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>', $date);
            })
            ->orderByDesc('effective_from')
            ->first();

        if (! $rate) {
            throw ValidationException::withMessages([
                'room_id' => ['No active hourly rate is configured for this room on the selected date.'],
            ]);
        }

        return $rate;
    }

    /**
     * Add a new effective-dated hourly rate while preserving non-overlapping intervals.
     */
    public function addRate(Room $room, int $hourlyRateMinor, string $effectiveFromDate): RoomRate
    {
        return DB::transaction(function () use ($room, $hourlyRateMinor, $effectiveFromDate): RoomRate {
            Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

            $duplicateExists = RoomRate::query()
                ->where('room_id', $room->id)
                ->whereDate('effective_from', $effectiveFromDate)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'effective_from' => ['A rate already exists for this room on the given effective date.'],
                ]);
            }

            /** @var RoomRate|null $previousRate */
            $previousRate = RoomRate::query()
                ->where('room_id', $room->id)
                ->where('effective_from', '<', $effectiveFromDate)
                ->orderByDesc('effective_from')
                ->first();

            /** @var RoomRate|null $nextRate */
            $nextRate = RoomRate::query()
                ->where('room_id', $room->id)
                ->where('effective_from', '>', $effectiveFromDate)
                ->orderBy('effective_from')
                ->first();

            if ($previousRate !== null && ($previousRate->effective_to === null || $previousRate->effective_to->toDateString() > $effectiveFromDate)) {
                $previousRate->update([
                    'effective_to' => $effectiveFromDate,
                ]);
            }

            return RoomRate::query()->create([
                'room_id' => $room->id,
                'hourly_rate' => $hourlyRateMinor,
                'effective_from' => $effectiveFromDate,
                'effective_to' => $nextRate?->effective_from->toDateString(),
            ]);
        });
    }
}
