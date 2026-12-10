<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiLogMiddleware
{
    /**
     * Sensitive request keys excluded from API logs.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
    ];

    /**
     * Handle an incoming request and defer logging until after response delivery.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $receivedAt = now();

        $response = $next($request);

        $durationMs = round((microtime(true) - $startedAt) * 1000, 2);
        $host = $request->getHost();
        $ip = $request->ip();
        $apiUrl = substr($request->fullUrl(), 0, 1000);
        $requestPayload = json_encode($request->except(self::SENSITIVE_KEYS)) ?: null;
        $responsePayload = $response->getContent() ?: null;

        defer(static function () use ($host, $ip, $apiUrl, $requestPayload, $responsePayload, $durationMs, $receivedAt): void {
            try {
                ApiLog::query()->create([
                    'host' => $host,
                    'ip' => $ip,
                    'api_request_object' => $requestPayload,
                    'api_response_object' => $responsePayload,
                    'api_url' => $apiUrl,
                    'duration' => $durationMs,
                    'received_at' => $receivedAt,
                ]);
            } catch (Throwable) {
                // Never fail the request lifecycle due to audit logging.
            }
        });

        return $response;
    }
}
