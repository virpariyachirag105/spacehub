<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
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
        return [
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('rooms', 'name')->where(
                    fn ($query) => $query->where('location_id', $this->integer('location_id')),
                ),
            ],
            'floor' => ['required', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'hourly_rate' => ['required', 'integer', 'min:1'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
