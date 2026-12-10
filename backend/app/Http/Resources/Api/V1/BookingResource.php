<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timezone = $this->relationLoaded('location') ? $this->location->timezone : 'UTC';

        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'room_id' => $this->room_id,
            'room_rate_id' => $this->room_rate_id,
            'title' => $this->title,
            'booked_by_name' => $this->booked_by_name,
            'timezone' => $timezone,
            'start_time_utc' => $this->start_time->utc()->toIso8601String(),
            'end_time_utc' => $this->end_time->utc()->toIso8601String(),
            'start_time_local' => $this->start_time->setTimezone($timezone)->format('Y-m-d H:i'),
            'end_time_local' => $this->end_time->setTimezone($timezone)->format('Y-m-d H:i'),
            'duration_minutes' => $this->duration_minutes,
            'hourly_rate_snapshot' => $this->hourly_rate_snapshot,
            'total_price' => $this->total_price,
            'currency' => $this->currency->value,
            'status' => $this->status->value,
            'created_by' => $this->whenLoaded('creator', fn (): array => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ]),
            'cancelled_by' => $this->whenLoaded('canceller', fn (): ?array => $this->canceller ? [
                'id' => $this->canceller->id,
                'name' => $this->canceller->name,
            ] : null),
            'cancelled_at' => $this->cancelled_at?->utc()->toIso8601String(),
            'room' => $this->whenLoaded('room', fn (): array => [
                'id' => $this->room->id,
                'name' => $this->room->name,
                'floor' => $this->room->floor,
                'capacity' => $this->room->capacity,
            ]),
            'location' => $this->whenLoaded('location', fn (): LocationResource => new LocationResource($this->location)),
        ];
    }
}
