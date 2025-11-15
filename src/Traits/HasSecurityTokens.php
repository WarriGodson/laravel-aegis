<?php

declare(strict_types=1);

namespace Aegis\\Traits;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Aegis\\Models\SessionToken;
use Aegis\\Services\TokenService;

trait HasSecurityTokens
{
    /**
     * Get all security tokens for this user.
     */
    public function securityTokens(): HasMany
    {
        return $this->hasMany(SessionToken::class, 'user_id');
    }

    /**
     * Create a new security token for this user.
     *
     * @return string The plain (unhashed) token - store this securely!
     */
    public function createSecurityToken(?Request $request = null): string
    {
        $tokenService = app(TokenService::class);
        $request = $request ?? request();

        $plainToken = $tokenService->generateToken();
        $tokenData = $tokenService->buildTokenRecord($plainToken, $request);

        $this->securityTokens()->create($tokenData);

        return $plainToken;
    }

    /**
     * Validate a security token for this user.
     *
     * @param string $plainToken The plain token to validate
     * @param Request|null $request The current request
     * @return SessionToken|null The token model if valid, null otherwise
     */
    public function validateSecurityToken(string $plainToken, ?Request $request = null): ?SessionToken
    {
        $tokenService = app(TokenService::class);
        $request = $request ?? request();

        return $tokenService->validate($this, $plainToken, $request);
    }

    /**
     * Revoke all security tokens for this user.
     */
    public function revokeAllSecurityTokens(): void
    {
        $this->securityTokens()->delete();
    }

    /**
     * Revoke a specific security token.
     */
    public function revokeSecurityToken(string $plainToken): bool
    {
        $tokenService = app(TokenService::class);
        $tokenHash = $tokenService->hash($plainToken);

        return $this->securityTokens()
            ->where('token_hash', $tokenHash)
            ->delete() > 0;
    }
}

