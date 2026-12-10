<?php

namespace App\Http\Resources\Api\V1;

use App\Models\CurrencyRate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CurrencyRate
 */
class CurrencyRateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_currency' => $this->from_currency->value,
            'to_currency' => $this->to_currency->value,
            'rate' => $this->rate,
            'effective_from' => $this->effective_from->toDateString(),
        ];
    }
}
