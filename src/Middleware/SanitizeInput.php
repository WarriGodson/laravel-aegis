<?php

declare(strict_types=1);

namespace Aegis\\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SanitizeInput
{
    /**
     * Malicious patterns to detect in strict mode.
     */
    protected array $maliciousPatterns = [
        '<script',
        'javascript:',
        'onerror=',
        'onload=',
        'onclick=',
        'onfocus=',
        'onmouseover=',
        '<iframe',
        'eval(',
        'expression(',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if package and sanitization are enabled
        if (!config('aegis.enabled', true)) {
            return $next($request);
        }

        if (!config('aegis.sanitize_input.enabled', true)) {
            return $next($request);
        }

        // Check if this URI should be excluded
        $excludeUris = config('aegis.sanitize_input.exclude_uris', []);
        foreach ($excludeUris as $pattern) {
            if (Str::is($pattern, $request->path())) {
                return $next($request);
            }
        }

        // Get excluded keys
        $excludeKeys = config('aegis.sanitize_input.exclude_keys', []);
        $strictMode = config('aegis.sanitize_input.strict_mode', false);

        // Sanitize all input
        $sanitized = $this->sanitizeArray($request->all(), $excludeKeys, $strictMode);

        // In strict mode, check for malicious patterns before sanitization
        if ($strictMode && $this->containsMaliciousContent($request->all(), $excludeKeys)) {
            Log::channel($this->getLogChannel())->warning('Malicious input detected', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
            ]);

            // Option A: Return 400 Bad Request
            // return response()->json(['error' => 'Invalid input detected'], 400);

            // Option B (default): Log and continue with sanitization
        }

        // Replace request input with sanitized version
        $request->merge($sanitized);

        return $next($request);
    }

    /**
     * Recursively sanitize an array of values.
     */
    protected function sanitizeArray(array $data, array $excludeKeys, bool $strictMode): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            // Skip excluded keys
            if (in_array($key, $excludeKeys, true)) {
                $sanitized[$key] = $value;
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value, $excludeKeys, $strictMode);
            } elseif (is_string($value)) {
                $sanitized[$key] = $this->sanitizeString($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize a string value.
     */
    protected function sanitizeString(string $value): string
    {
        // Allow some basic HTML tags
        $value = strip_tags($value, '<b><i><strong><em><u><br><p>');

        // Encode HTML entities
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Check if input contains malicious patterns.
     */
    protected function containsMaliciousContent(array $data, array $excludeKeys): bool
    {
        foreach ($data as $key => $value) {
            if (in_array($key, $excludeKeys, true)) {
                continue;
            }

            if (is_array($value)) {
                if ($this->containsMaliciousContent($value, $excludeKeys)) {
                    return true;
                }
            } elseif (is_string($value)) {
                $lowerValue = strtolower($value);
                foreach ($this->maliciousPatterns as $pattern) {
                    if (str_contains($lowerValue, strtolower($pattern))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Get the log channel for security events.
     */
    protected function getLogChannel(): string
    {
        return config('aegis.fingerprint.log_channel', 'security');
    }

    /**
     * Static helper to sanitize a value (string or array) programmatically.
     *
     * @param string|array $value
     * @param array $options ['exclude_keys' => [], 'strict_mode' => false]
     * @return string|array
     */
    public static function sanitizeValue(string|array $value, array $options = []): string|array
    {
        $excludeKeys = $options['exclude_keys'] ?? config('aegis.sanitize_input.exclude_keys', []);
        $strictMode = $options['strict_mode'] ?? config('aegis.sanitize_input.strict_mode', false);

        $instance = new self();

        if (is_array($value)) {
            return $instance->sanitizeArray($value, $excludeKeys, $strictMode);
        }

        return $instance->sanitizeString($value);
    }
}

