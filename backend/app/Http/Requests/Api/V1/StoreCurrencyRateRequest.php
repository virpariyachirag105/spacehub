<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCurrencyRateRequest extends FormRequest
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
            'from_currency' => ['required', 'string', Rule::in(Currency::values())],
            'to_currency' => ['required', 'string', Rule::in(Currency::values()), 'different:from_currency'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
