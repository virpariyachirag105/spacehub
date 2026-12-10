<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Room
 */
class RoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $currentRate = null;

        if ($this->relationLoaded('rates') && $this->relationLoaded('location')) {
            $todayLocal = CarbonImmutable::now($this->location->timezone)->toDateString();

            $currentRate = $this->rates
                ->first(static fn ($rate): bool => $rate->effective_from->toDateString() <= $todayLocal
                    && ($rate->effective_to === null || $rate->effective_to->toDateString() > $todayLocal));
        }

        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'floor' => $this->floor,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'currency' => $this->whenLoaded('location', fn (): string => $this->location->currency->value),
            'location' => $this->whenLoaded('location', fn (): LocationResource => new LocationResource($this->location)),
            'current_rate' => $currentRate !== null ? new RoomRateResource($currentRate) : null,
            'rates' => $this->whenLoaded('rates', fn () => RoomRateResource::collection($this->rates)),
        ];
    }
}
