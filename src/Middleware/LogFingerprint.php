<?php

declare(strict_types=1);

namespace Aegis\\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogFingerprint
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if package and fingerprinting are enabled
        if (!config('aegis.enabled', true)) {
            return $next($request);
        }

        if (!config('aegis.fingerprint.enabled', true)) {
            return $next($request);
        }

        // Read JA3 and JA4 headers (added by reverse proxy)
        $ja3Header = config('aegis.fingerprint.header_ja3', 'X-Client-JA3');
        $ja4Header = config('aegis.fingerprint.header_ja4', 'X-Client-JA4');

        $ja3 = $request->header($ja3Header);
        $ja4 = $request->header($ja4Header);

        // Log if either fingerprint is present
        if ($ja3 || $ja4) {
            Log::channel($this->getLogChannel())->info('Client fingerprint detected', [
                'ip' => $request->ip(),
                'ja3' => $ja3,
                'ja4' => $ja4,
                'user_agent' => $request->userAgent(),
                'path' => $request->path(),
                'method' => $request->method(),
            ]);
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

