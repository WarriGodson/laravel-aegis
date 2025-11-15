<?php

declare(strict_types=1);

namespace Aegis\\Middleware;

use Closure;
use Illuminate\Http\Request;
use Aegis\\Events\SuspiciousBehaviorDetected;
use Aegis\\Services\SuspiciousBehaviorService;
use Symfony\Component\HttpFoundation\Response;

class SuspiciousBehaviorThrottle
{
    protected SuspiciousBehaviorService $behaviorService;

    public function __construct(SuspiciousBehaviorService $behaviorService)
    {
        $this->behaviorService = $behaviorService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if package and behavior throttling are enabled
        if (!config('aegis.enabled', true)) {
            return $next($request);
        }

        if (!config('aegis.suspicious_behavior.enabled', true)) {
            return $next($request);
        }

        $ip = $request->ip();

        // Check if IP is already blocked
        if ($this->behaviorService->isBlocked($ip)) {
            event(new SuspiciousBehaviorDetected($ip, $this->behaviorService->getScore($ip), $request));

            return response()->json([
                'error' => 'Too many suspicious requests',
            ], 429);
        }

        // Process the request
        $response = $next($request);

        // Score based on response status
        $statusCode = $response->getStatusCode();

        if ($statusCode >= 500) {
            $this->behaviorService->addScore($ip, '5xx_error');
        } elseif ($statusCode >= 400 && $statusCode < 500) {
            $this->behaviorService->addScore($ip, '4xx_error');
        }

        return $response;
    }
}

