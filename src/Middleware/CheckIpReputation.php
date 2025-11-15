<?php

declare(strict_types=1);

namespace Aegis\\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Aegis\\Events\IpBlocked;
use Aegis\\Services\IpReputationService;
use Symfony\Component\HttpFoundation\Response;

class CheckIpReputation
{
    protected IpReputationService $ipReputationService;

    public function __construct(IpReputationService $ipReputationService)
    {
        $this->ipReputationService = $ipReputationService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if package and IP reputation are enabled
        if (!config('aegis.enabled', true)) {
            return $next($request);
        }

        if (!config('aegis.ip_reputation.enabled', false)) {
            return $next($request);
        }

        $ip = $request->ip();
        $score = $this->ipReputationService->getScore($ip);

        if ($this->ipReputationService->shouldBlock($score)) {
            $failMode = config('aegis.ip_reputation.fail_mode', 'log');

            // Fire event
            event(new IpBlocked($ip, $score, $request));

            if ($failMode === 'block') {
                Log::channel($this->getLogChannel())->warning('IP blocked due to bad reputation', [
                    'ip' => $ip,
                    'score' => $score,
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'error' => 'Access forbidden',
                ], 403);
            }

            if ($failMode === 'log') {
                Log::channel($this->getLogChannel())->warning('Suspicious IP detected (not blocked)', [
                    'ip' => $ip,
                    'score' => $score,
                    'path' => $request->path(),
                ]);
            }

            // fail_mode === 'ignore' or default: continue
        }

        return $next($request);
    }

    /**
     * Get the log channel for security events.
     */
    protected function getLogChannel(): string
    {
        return config('aegis.fingerprint.log_channel', 'security');
    }
}

