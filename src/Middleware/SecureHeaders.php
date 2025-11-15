<?php

declare(strict_types=1);

namespace Aegis\\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureHeaders
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if package and headers are enabled
        if (!config('aegis.enabled', true)) {
            return $next($request);
        }

        if (!config('aegis.headers.enabled', true)) {
            return $next($request);
        }

        $response = $next($request);

        // Add HSTS header
        if (config('aegis.headers.hsts.enabled', true)) {
            $hstsValue = $this->buildHstsHeader();
            if ($hstsValue) {
                $response->headers->set('Strict-Transport-Security', $hstsValue);
            }
        }

        // Add Content-Security-Policy
        if (config('aegis.headers.csp.enabled', true)) {
            $cspPolicy = config('aegis.headers.csp.policy');
            if ($cspPolicy) {
                $response->headers->set('Content-Security-Policy', $cspPolicy);
            }
        }

        // Add X-Frame-Options
        $frameOptions = config('aegis.headers.frame_options');
        if ($frameOptions) {
            $response->headers->set('X-Frame-Options', $frameOptions);
        }

        // Add X-Content-Type-Options
        $contentTypeOptions = config('aegis.headers.x_content_type_options');
        if ($contentTypeOptions) {
            $response->headers->set('X-Content-Type-Options', $contentTypeOptions);
        }

        // Add Referrer-Policy
        $referrerPolicy = config('aegis.headers.referrer_policy');
        if ($referrerPolicy) {
            $response->headers->set('Referrer-Policy', $referrerPolicy);
        }

        // Add Permissions-Policy
        $permissionsPolicy = config('aegis.headers.permissions_policy');
        if ($permissionsPolicy) {
            $response->headers->set('Permissions-Policy', $permissionsPolicy);
        }

        return $response;
    }

    /**
     * Build the HSTS header value.
     */
    protected function buildHstsHeader(): string
    {
        $maxAge = config('aegis.headers.hsts.max_age', 31536000);
        $includeSubdomains = config('aegis.headers.hsts.include_subdomains', true);
        $preload = config('aegis.headers.hsts.preload', true);

        $value = "max-age={$maxAge}";

        if ($includeSubdomains) {
            $value .= '; includeSubDomains';
        }

        if ($preload) {
            $value .= '; preload';
        }

        return $value;
    }

    /**
     * Static helper to apply security headers to a response programmatically.
     *
     * @param Response $response
     * @param array $override Override specific header values ['hsts' => '...', 'csp' => '...', etc.]
     * @return Response
     */
    public static function applyHeaders(Response $response, array $override = []): Response
    {
        $instance = new self();

        // Add HSTS header
        if (config('aegis.headers.hsts.enabled', true)) {
            $hstsValue = $override['hsts'] ?? $instance->buildHstsHeader();
            if ($hstsValue) {
                $response->headers->set('Strict-Transport-Security', $hstsValue);
            }
        }

        // Add Content-Security-Policy
        if (config('aegis.headers.csp.enabled', true)) {
            $cspPolicy = $override['csp'] ?? config('aegis.headers.csp.policy');
            if ($cspPolicy) {
                $response->headers->set('Content-Security-Policy', $cspPolicy);
            }
        }

        // Add X-Frame-Options
        $frameOptions = $override['frame_options'] ?? config('aegis.headers.frame_options');
        if ($frameOptions) {
            $response->headers->set('X-Frame-Options', $frameOptions);
        }

        // Add X-Content-Type-Options
        $contentTypeOptions = $override['x_content_type_options'] ?? config('aegis.headers.x_content_type_options');
        if ($contentTypeOptions) {
            $response->headers->set('X-Content-Type-Options', $contentTypeOptions);
        }

        // Add Referrer-Policy
        $referrerPolicy = $override['referrer_policy'] ?? config('aegis.headers.referrer_policy');
        if ($referrerPolicy) {
            $response->headers->set('Referrer-Policy', $referrerPolicy);
        }

        // Add Permissions-Policy
        $permissionsPolicy = $override['permissions_policy'] ?? config('aegis.headers.permissions_policy');
        if ($permissionsPolicy) {
            $response->headers->set('Permissions-Policy', $permissionsPolicy);
        }

        return $response;
    }
}

