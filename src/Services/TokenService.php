<?php

declare(strict_types=1);

namespace Aegis\\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Aegis\\Models\SessionToken;

class TokenService
{
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Generate a random token.
     *
     * @return string A 64-character random string
     */
    public function generateToken(): string
    {
        return Str::random(64);
    }

    /**
     * Hash a plain token using the configured algorithm.
     *
     * @param string $token The plain token
     * @return string The hashed token
     */
    public function hash(string $token): string
    {
        $algo = $this->config['hash_algo'] ?? 'sha256';

        return hash($algo, $token);
    }

    /**
     * Build a token record array for database insertion.
     *
     * @param string $plainToken The plain token (will be hashed)
     * @param Request $request The current request
     * @return array Token record data
     */
    public function buildTokenRecord(string $plainToken, Request $request): array
    {
        $expirationMinutes = $this->config['expiration_minutes'] ?? (60 * 24 * 30);

        return [
            'token_hash' => $this->hash($plainToken),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'last_used_at' => now(),
            'expires_at' => now()->addMinutes($expirationMinutes),
        ];
    }

    /**
     * Validate a token for a given user.
     *
     * @param mixed $user The user model (must have securityTokens relationship)
     * @param string $plainToken The plain token to validate
     * @param Request $request The current request
     * @return SessionToken|null The token model if valid, null otherwise
     */
    public function validate($user, string $plainToken, Request $request): ?SessionToken
    {
        $tokenHash = $this->hash($plainToken);

        /** @var SessionToken|null $token */
        $token = $user->securityTokens()
            ->where('token_hash', $tokenHash)
            ->valid()
            ->first();

        if (!$token) {
            return null;
        }

        // If single session per user is enabled, delete other tokens
        if ($this->config['single_session_per_user'] ?? false) {
            $user->securityTokens()
                ->where('id', '!=', $token->id)
                ->delete();
        }

        // Update token metadata
        $token->update([
            'last_used_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // TODO: Implement token rotation logic if rotate_on_use is enabled
        // This would involve generating a new token and invalidating the old one
        // to prevent token reuse attacks

        return $token;
    }

    /**
     * Check if tokens are enabled in the configuration.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config['enabled'] ?? false;
    }

    /**
     * Generate a new security token for a user.
     * 
     * @param mixed $user User model with HasSecurityTokens trait
     * @return string Plain token (store securely!)
     */
    public function generateFor($user): string
    {
        $plainToken = $this->generateToken();
        $tokenData = $this->buildTokenRecord($plainToken, request());

        $user->securityTokens()->create($tokenData);

        return $plainToken;
    }

    /**
     * Revoke all tokens for a user (useful for logout all sessions).
     *
     * @param mixed $user
     * @return void
     */
    public function revokeAll($user): void
    {
        $user->securityTokens()->delete();
    }
}

