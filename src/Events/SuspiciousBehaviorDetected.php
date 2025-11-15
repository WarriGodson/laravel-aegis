<?php

declare(strict_types=1);

namespace Aegis\\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\SerializesModels;

class SuspiciousBehaviorDetected
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $ip;
    public int $behaviorScore;
    public string $userAgent;
    public string $path;
    public string $method;

    /**
     * Create a new event instance.
     */
    public function __construct(string $ip, int $behaviorScore, Request $request)
    {
        $this->ip = $ip;
        $this->behaviorScore = $behaviorScore;
        $this->userAgent = $request->userAgent() ?? '';
        $this->path = $request->path();
        $this->method = $request->method();
    }
}

