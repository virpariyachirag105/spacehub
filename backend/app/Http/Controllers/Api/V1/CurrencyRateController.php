<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCurrencyRateRequest;
use App\Http\Resources\Api\V1\CurrencyRateResource;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CurrencyRateController extends Controller
{
    public function __construct(private readonly ExchangeRateService $exchangeRateService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('manage-currency-rates');

        $perPage = min(
            max((int) $request->integer('per_page', (int) config('spacehub.pagination.per_page', 15)), 1),
            100,
        );

        return CurrencyRateResource::collection($this->exchangeRateService->listRates($perPage));
    }

    public function store(StoreCurrencyRateRequest $request): JsonResponse
    {
        Gate::authorize('manage-currency-rates');

        /** @var array{from_currency: string, to_currency: string, rate: string|int|float, effective_from: string} $data */
        $data = $request->validated();

        $rate = $this->exchangeRateService->createRate(
            Currency::from($data['from_currency']),
            Currency::from($data['to_currency']),
            (string) $data['rate'],
            $data['effective_from'],
        );

        return (new CurrencyRateResource($rate))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
