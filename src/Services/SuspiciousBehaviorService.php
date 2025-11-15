<?php

declare(strict_types=1);

namespace Aegis\\Services;

use Illuminate\Support\Facades\Redis;

class SuspiciousBehaviorService
{
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Get the Redis key for an IP address.
     *
     * @param string $ip
     * @return string
     */
    public function key(string $ip): string
    {
        return "Aegis:behavior:{$ip}";
    }

    /**
     * Add points to an IP's suspicious behavior score.
     *
     * @param string $ip The IP address
     * @param string $reason The reason for adding points (e.g., 'failed_login', '4xx_error')
     * @return int The new score
     */
    public function addScore(string $ip, string $reason): int
    {
        $weight = $this->config['weights'][$reason] ?? 0;

        if ($weight === 0) {
            return $this->getScore($ip);
        }

        $key = $this->key($ip);
        $decaySeconds = $this->config['decay_seconds'] ?? 600;

        $redis = Redis::connection();
        $newScore = $redis->incrby($key, $weight);
        $redis->expire($key, $decaySeconds);

        return (int) $newScore;
    }

    /**
     * Get the current suspicious behavior score for an IP.
     *
     * @param string $ip
     * @return int
     */
    public function getScore(string $ip): int
    {
        $key = $this->key($ip);
        $score = Redis::connection()->get($key);

        return $score ? (int) $score : 0;
    }

    /**
     * Check if an IP is currently blocked due to suspicious behavior.
     *
     * @param string $ip
     * @return bool
     */
    public function isBlocked(string $ip): bool
    {
        $score = $this->getScore($ip);
        $threshold = $this->config['score_threshold'] ?? 100;

        return $score >= $threshold;
    }

    /**
     * Reset the score for an IP address.
     *
     * @param string $ip
     * @return void
     */
    public function resetScore(string $ip): void
    {
        Redis::connection()->del($this->key($ip));
    }

    /**
     * Alias for resetScore() for cleaner API.
     *
     * @param string $ip
     * @return void
     */
    public function reset(string $ip): void
    {
        $this->resetScore($ip);
    }

    /**
     * Get the score threshold for blocking.
     *
     * @return int
     */
    public function getThreshold(): int
    {
        return $this->config['score_threshold'] ?? 100;
    }
}

