<?php

declare(strict_types=1);

namespace Aegis\\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Aegis\\Services\IpReputationService;
use Illuminate\Support\Facades\Cache;

class IpReputationServiceTest extends TestCase
{
    public function test_it_returns_null_when_disabled()
    {
        $config = ['enabled' => false];
        $service = new IpReputationService($config);

        $score = $service->getScore('8.8.8.8');

        $this->assertNull($score);
    }

    public function test_it_returns_null_when_no_api_key()
    {
        $config = [
            'enabled' => true,
            'abuseipdb' => [
                'api_key' => null,
                'cache_ttl' => 3600,
            ],
        ];
        $service = new IpReputationService($config);

        $score = $service->getScore('8.8.8.8');

        $this->assertNull($score);
    }

    public function test_should_block_returns_false_for_null_score()
    {
        $config = ['enabled' => false];
        $service = new IpReputationService($config);

        $this->assertFalse($service->shouldBlock(null));
    }

    public function test_should_block_returns_true_for_high_score()
    {
        $config = [
            'enabled' => true,
            'abuseipdb' => [
                'min_score_to_block' => 80,
            ],
        ];
        $service = new IpReputationService($config);

        $this->assertTrue($service->shouldBlock(85));
        $this->assertTrue($service->shouldBlock(100));
    }

    public function test_should_block_returns_false_for_low_score()
    {
        $config = [
            'enabled' => true,
            'abuseipdb' => [
                'min_score_to_block' => 80,
            ],
        ];
        $service = new IpReputationService($config);

        $this->assertFalse($service->shouldBlock(50));
        $this->assertFalse($service->shouldBlock(79));
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}

