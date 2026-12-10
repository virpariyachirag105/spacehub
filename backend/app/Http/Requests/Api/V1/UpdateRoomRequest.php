<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Room $room */
        $room = $this->route('room');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('rooms', 'name')
                    ->where(fn ($query) => $query->where('location_id', $room->location_id))
                    ->ignore($room->id),
            ],
            'floor' => ['sometimes', 'required', 'string', 'max:30'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
