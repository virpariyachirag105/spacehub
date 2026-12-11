<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Location;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $room = $this->route('room');
        $timezone = $room instanceof Room
            ? Location::query()->whereKey($room->location_id)->value('timezone')
            : null;

        $today = CarbonImmutable::now(is_string($timezone) ? $timezone : 'UTC')->toDateString();

        return [
            'hourly_rate' => ['required', 'integer', 'min:1'],
            'effective_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'effective_from.after_or_equal' => 'The effective from date cannot be in the past.',
        ];
    }
}
