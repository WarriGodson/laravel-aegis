<?php

declare(strict_types=1);

namespace Aegis\\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class IpReputationService
{
    protected array $config;
    protected Client $client;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->client = new Client([
            'timeout' => 2.5,
            'connect_timeout' => 2.0,
        ]);
    }

    /**
     * Get the reputation score for an IP address.
     *
     * @param string $ip The IP address to check
     * @return int|null The abuse confidence score (0-100), or null if unavailable
     */
    public function getScore(string $ip): ?int
    {
        if (!$this->isEnabled()) {
            return null;
        }

        if (!$this->hasApiKey()) {
            return null;
        }

        $cacheKey = "Aegis:iprep:{$ip}";
        $cacheTtl = $this->config['abuseipdb']['cache_ttl'] ?? 3600;

        return Cache::remember($cacheKey, $cacheTtl, function () use ($ip) {
            return $this->fetchScoreFromAbuseIPDB($ip);
        });
    }

    /**
     * Determine if an IP should be blocked based on its score.
     *
     * @param int|null $score The reputation score
     * @return bool Whether the IP should be blocked
     */
    public function shouldBlock(?int $score): bool
    {
        if ($score === null) {
            return false;
        }

        $minScore = $this->config['abuseipdb']['min_score_to_block'] ?? 80;

        return $score >= $minScore;
    }

    /**
     * Fetch the score from AbuseIPDB API.
     *
     * @param string $ip
     * @return int|null
     */
    protected function fetchScoreFromAbuseIPDB(string $ip): ?int
    {
        try {
            $response = $this->client->get($this->config['abuseipdb']['endpoint'], [
                'query' => [
                    'ipAddress' => $ip,
                    'maxAgeInDays' => 90,
                    'verbose' => false,
                ],
                'headers' => [
                    'Key' => $this->config['abuseipdb']['api_key'],
                    'Accept' => 'application/json',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (isset($data['data']['abuseConfidenceScore'])) {
                return (int) $data['data']['abuseConfidenceScore'];
            }

            Log::channel($this->getLogChannel())
                ->warning('AbuseIPDB response missing score', ['ip' => $ip, 'data' => $data]);

            return null;
        } catch (GuzzleException $e) {
            Log::channel($this->getLogChannel())
                ->warning('AbuseIPDB API request failed', [
                    'ip' => $ip,
                    'error' => $e->getMessage(),
                ]);

            return null;
        }
    }

    /**
     * Check if IP reputation checking is enabled.
     */
    protected function isEnabled(): bool
    {
        return $this->config['enabled'] ?? false;
    }

    /**
     * Check if an API key is configured.
     */
    protected function hasApiKey(): bool
    {
        return !empty($this->config['abuseipdb']['api_key']);
    }

    /**
     * Get the log channel for security events.
     */
    protected function getLogChannel(): string
    {
        return config('aegis.fingerprint.log_channel', 'security');
    }
}

