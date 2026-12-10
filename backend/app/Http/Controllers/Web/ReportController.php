<?php

namespace App\Http\Controllers\Web;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCurrencyRateRequest;
use App\Models\Location;
use App\Services\ExchangeRateService;
use App\Services\RevenueReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly RevenueReportService $revenueReportService,
        private readonly ExchangeRateService $exchangeRateService,
    ) {}

    public function revenue(Request $request): View
    {
        Gate::authorize('view-revenue-report');

        $from = $request->filled('from')
            ? (string) $request->string('from')
            : CarbonImmutable::now('Asia/Kolkata')->subDays(7)->toDateString();
        $to = $request->filled('to')
            ? (string) $request->string('to')
            : CarbonImmutable::now('Asia/Kolkata')->toDateString();
        $currency = $request->filled('currency')
            ? (string) $request->string('currency')
            : Currency::USD->value;
        $locationId = $request->filled('location_id') ? $request->integer('location_id') : null;

        $report = null;
        $reportError = null;

        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'currency' => ['nullable', 'string', Rule::in(Currency::values())],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);

        try {
            $report = $this->revenueReportService->generate(
                $from,
                $to,
                Currency::from($currency),
                $locationId,
            );
        } catch (ValidationException $e) {
            $reportError = collect($e->errors())->flatten()->first();
        }

        return view('admin.revenue', [
            'from' => $from,
            'to' => $to,
            'currency' => $currency,
            'locationId' => $locationId,
            'locations' => Location::query()->orderBy('name')->get(),
            'currencies' => Currency::cases(),
            'report' => $report,
            'reportError' => $reportError,
        ]);
    }

    public function currencyRates(): View
    {
        Gate::authorize('manage-currency-rates');

        return view('admin.currency-rates', [
            'rates' => $this->exchangeRateService->listRates(30),
            'currencies' => Currency::cases(),
        ]);
    }

    public function storeCurrencyRate(StoreCurrencyRateRequest $request): RedirectResponse
    {
        Gate::authorize('manage-currency-rates');

        /** @var array{from_currency: string, to_currency: string, rate: string|int|float, effective_from: string} $data */
        $data = $request->validated();

        $this->exchangeRateService->createRate(
            Currency::from($data['from_currency']),
            Currency::from($data['to_currency']),
            (string) $data['rate'],
            $data['effective_from'],
        );

        return redirect()
            ->route('web.admin.currency-rates.index')
            ->with('status', 'Exchange rate added.');
    }
}
