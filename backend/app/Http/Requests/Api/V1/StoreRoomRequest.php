<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Location;
use Carbon\CarbonImmutable;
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
        $timezone = Location::query()
            ->whereKey($this->integer('location_id'))
            ->value('timezone');

        $today = CarbonImmutable::now(is_string($timezone) ? $timezone : 'UTC')->toDateString();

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
