<?php

declare(strict_types=1);

namespace Aegis\\Tests\Unit;

use Orchestra\Testbench\TestCase;
use Aegis\\Services\SuspiciousBehaviorService;
use Illuminate\Support\Facades\Redis;

class SuspiciousBehaviorServiceTest extends TestCase
{
    protected SuspiciousBehaviorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $config = [
            'score_threshold' => 100,
            'decay_seconds' => 600,
            'weights' => [
                'failed_login' => 30,
                'too_many_requests' => 10,
                '4xx_error' => 5,
                '5xx_error' => 10,
            ],
        ];

        $this->service = new SuspiciousBehaviorService($config);
    }

    protected function tearDown(): void
    {
        // Clean up Redis keys
        Redis::connection()->flushdb();
        parent::tearDown();
    }

    public function test_it_can_add_score_for_an_ip()
    {
        $ip = '192.168.1.1';

        $score = $this->service->addScore($ip, 'failed_login');

        $this->assertEquals(30, $score);
        $this->assertEquals(30, $this->service->getScore($ip));
    }

    public function test_it_accumulates_scores()
    {
        $ip = '192.168.1.1';

        $this->service->addScore($ip, 'failed_login'); // 30
        $this->service->addScore($ip, '4xx_error'); // 5
        $score = $this->service->addScore($ip, '5xx_error'); // 10

        $this->assertEquals(45, $score);
    }

    public function test_it_blocks_ip_when_threshold_exceeded()
    {
        $ip = '192.168.1.1';

        $this->assertFalse($this->service->isBlocked($ip));

        // Add enough score to exceed threshold (100)
        $this->service->addScore($ip, 'failed_login'); // 30
        $this->service->addScore($ip, 'failed_login'); // 60
        $this->service->addScore($ip, 'failed_login'); // 90
        $this->assertFalse($this->service->isBlocked($ip));

        $this->service->addScore($ip, 'failed_login'); // 120

        $this->assertTrue($this->service->isBlocked($ip));
    }

    public function test_it_can_reset_score()
    {
        $ip = '192.168.1.1';

        $this->service->addScore($ip, 'failed_login');
        $this->assertEquals(30, $this->service->getScore($ip));

        $this->service->resetScore($ip);
        $this->assertEquals(0, $this->service->getScore($ip));
    }

    public function test_it_returns_zero_for_unknown_ip()
    {
        $ip = '192.168.1.99';

        $this->assertEquals(0, $this->service->getScore($ip));
        $this->assertFalse($this->service->isBlocked($ip));
    }
}

