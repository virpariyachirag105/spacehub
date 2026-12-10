<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RevenueReportRequest;
use App\Services\RevenueReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function __construct(private readonly RevenueReportService $revenueReportService) {}

    public function revenue(RevenueReportRequest $request): JsonResponse
    {
        Gate::authorize('view-revenue-report');

        /** @var array{from: string, to: string, currency: string, location_id?: int|null} $data */
        $data = $request->validated();

        $report = $this->revenueReportService->generate(
            $data['from'],
            $data['to'],
            Currency::from($data['currency']),
            isset($data['location_id']) ? (int) $data['location_id'] : null,
        );

        return response()->json([
            'data' => $report,
        ]);
    }
}
