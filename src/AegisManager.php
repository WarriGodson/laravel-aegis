<?php

declare(strict_types=1);

namespace Aegis;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Aegis\\Middleware\SanitizeInput as SanitizeInputMiddleware;
use Aegis\\Middleware\SecureHeaders as SecureHeadersMiddleware;
use Aegis\\Services\IpReputationService;
use Aegis\\Services\SuspiciousBehaviorService;
use Aegis\\Services\TokenService;
use Symfony\Component\HttpFoundation\Response;

class AegisManager
{
    protected Application $app;
    protected IpReputationService $ipReputationService;
    protected SuspiciousBehaviorService $behaviorService;
    protected TokenService $tokenService;

    public function __construct(Application $app)
    {
        $this->app = $app;
        $this->ipReputationService = $app->make(IpReputationService::class);
        $this->behaviorService = $app->make(SuspiciousBehaviorService::class);
        $this->tokenService = $app->make(TokenService::class);
    }

    /**
     * Sanitize input (string, array, or Request object).
     *
     * @param string|array|Request $input
     * @param array $options
     * @return string|array|Request
     */
    public function sanitize(string|array|Request $input, array $options = []): string|array|Request
    {
        if ($input instanceof Request) {
            // Sanitize all request input and merge back
            $sanitized = SanitizeInputMiddleware::sanitizeValue($input->all(), $options);
            $input->merge($sanitized);
            return $input;
        }

        return SanitizeInputMiddleware::sanitizeValue($input, $options);
    }

    /**
     * Apply security headers to a response.
     *
     * @param Response $response
     * @param array $override Override specific header values
     * @return Response
     */
    public function applyHeaders(Response $response, array $override = []): Response
    {
        return SecureHeadersMiddleware::applyHeaders($response, $override);
    }

    /**
     * Add points to an IP's suspicious behavior score.
     *
     * @param string $ip
     * @param string $reason
     * @return int New score
     */
    public function addBehaviorScore(string $ip, string $reason): int
    {
        return $this->behaviorService->addScore($ip, $reason);
    }

    /**
     * Check if an IP is blocked due to suspicious behavior.
     *
     * @param string $ip
     * @return bool
     */
    public function isBlocked(string $ip): bool
    {
        return $this->behaviorService->isBlocked($ip);
    }

    /**
     * Reset suspicious behavior score for an IP.
     *
     * @param string $ip
     * @return void
     */
    public function resetBehaviorScore(string $ip): void
    {
        $this->behaviorService->reset($ip);
    }

    /**
     * Log TLS fingerprint from request.
     *
     * @param Request $request
     * @return void
     */
    public function logFingerprint(Request $request): void
    {
        $fingerprint = $this->extractFingerprint($request);

        if ($fingerprint['ja3'] || $fingerprint['ja4']) {
            Log::channel($this->getLogChannel())->info('Client fingerprint detected', $fingerprint);
        }
    }

    /**
     * Extract JA3/JA4 fingerprint data from request.
     *
     * @param Request $request
     * @return array
     */
    public function extractFingerprint(Request $request): array
    {
        $ja3Header = config('aegis.fingerprint.header_ja3', 'X-Client-JA3');
        $ja4Header = config('aegis.fingerprint.header_ja4', 'X-Client-JA4');

        return [
            'ja3' => $request->header($ja3Header),
            'ja4' => $request->header($ja4Header),
            'ip' => $request->ip(),
            'ua' => $request->userAgent(),
            'path' => $request->path(),
            'method' => $request->method(),
        ];
    }

    /**
     * Get IP reputation score.
     *
     * @param string $ip
     * @return int|null
     */
    public function ipScore(string $ip): ?int
    {
        return $this->ipReputationService->getScore($ip);
    }

    /**
     * Check if an IP should be blocked based on reputation.
     *
     * @param string $ip
     * @return bool
     */
    public function shouldBlockIp(string $ip): bool
    {
        $score = $this->ipScore($ip);
        return $this->ipReputationService->shouldBlock($score);
    }

    /**
     * Create a security token for a user.
     *
     * @param mixed $user User model with HasSecurityTokens trait
     * @return string Plain token (store securely!)
     */
    public function createToken($user): string
    {
        return $this->tokenService->generateFor($user);
    }

    /**
     * Validate a security token for a user.
     *
     * @param mixed $user
     * @param string $token
     * @return \Aegis\\Models\SessionToken|null
     */
    public function validateToken($user, string $token)
    {
        return $this->tokenService->validate($user, $token, request());
    }

    /**
     * Revoke all security tokens for a user.
     *
     * @param mixed $user
     * @return void
     */
    public function revokeAllTokens($user): void
    {
        $this->tokenService->revokeAll($user);
    }

    /**
     * Get the log channel for security events.
     *
     * @return string
     */
    protected function getLogChannel(): string
    {
        return config('aegis.fingerprint.log_channel', 'security');
    }
}

