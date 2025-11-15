<?php

declare(strict_types=1);

namespace Aegis\\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string|array|Request sanitize(string|array|Request $input, array $options = [])
 * @method static \Symfony\Component\HttpFoundation\Response applyHeaders(\Symfony\Component\HttpFoundation\Response $response, array $override = [])
 * @method static int addBehaviorScore(string $ip, string $reason)
 * @method static bool isBlocked(string $ip)
 * @method static void resetBehaviorScore(string $ip)
 * @method static void logFingerprint(\Illuminate\Http\Request $request)
 * @method static array extractFingerprint(\Illuminate\Http\Request $request)
 * @method static int|null ipScore(string $ip)
 * @method static bool shouldBlockIp(string $ip)
 * @method static string createToken($user)
 * @method static \Aegis\\Models\SessionToken|null validateToken($user, string $token)
 * @method static void revokeAllTokens($user)
 *
 * @see \Aegis\\AegisManager
 */
class Aegis extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'Aegis';
    }
}

