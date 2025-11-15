<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Security Shield Global Enable/Disable
    |--------------------------------------------------------------------------
    |
    | Master switch for the entire package. Set to false to completely
    | disable all security shield features.
    |
    */

    'enabled' => env('SECURITY_SHIELD_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Auto Middleware Injection
    |--------------------------------------------------------------------------
    |
    | Automatically inject security middleware into web and api route groups.
    | You can disable this and manually apply middleware using route aliases.
    |
    */

    'auto_middleware' => [
        'enabled' => env('SECURITY_SHIELD_AUTO_MIDDLEWARE', true),
        'web' => [
            \Aegis\\Middleware\SanitizeInput::class,
            \Aegis\\Middleware\SecureHeaders::class,
            \Aegis\\Middleware\SuspiciousBehaviorThrottle::class,
        ],
        'api' => [
            \Aegis\\Middleware\SanitizeInput::class,
            \Aegis\\Middleware\CheckIpReputation::class,
            \Aegis\\Middleware\SuspiciousBehaviorThrottle::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Input Sanitization
    |--------------------------------------------------------------------------
    |
    | Automatically sanitize user input to prevent XSS attacks. This works
    | alongside Laravel's CSRF protection, not as a replacement.
    |
    */

    'sanitize_input' => [
        'enabled' => env('SECURITY_SHIELD_SANITIZE', true),
        
        // URIs that should skip sanitization (glob patterns)
        'exclude_uris' => [
            // 'admin/wysiwyg/*',
        ],
        
        // Input keys that should not be sanitized
        'exclude_keys' => ['password', 'password_confirmation', 'token', 'secret'],
        
        // Strict mode: reject requests with obviously malicious patterns
        'strict_mode' => env('SECURITY_SHIELD_SANITIZE_STRICT', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Client Fingerprinting (JA3/JA4)
    |--------------------------------------------------------------------------
    |
    | Log TLS fingerprints from client connections. These headers should be
    | added by your reverse proxy (nginx, Cloudflare, etc.), not calculated
    | in PHP for performance reasons.
    |
    */

    'fingerprint' => [
        'enabled' => env('SECURITY_SHIELD_FINGERPRINT', true),
        'header_ja3' => 'X-Client-JA3',
        'header_ja4' => 'X-Client-JA4',
        'log_channel' => env('SECURITY_SHIELD_LOG_CHANNEL', 'security'),
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Reputation Scoring
    |--------------------------------------------------------------------------
    |
    | Check IP addresses against AbuseIPDB or other reputation services.
    | Disabled by default as it requires an API key and can add latency.
    |
    */

    'ip_reputation' => [
        'enabled' => env('SECURITY_SHIELD_IP_REPUTATION', false),
        'provider' => 'abuseipdb',
        
        'abuseipdb' => [
            'api_key' => env('ABUSEIPDB_API_KEY'),
            'endpoint' => 'https://api.abuseipdb.com/api/v2/check',
            'min_score_to_block' => env('SECURITY_SHIELD_IP_MIN_SCORE', 80),
            'cache_ttl' => env('SECURITY_SHIELD_IP_CACHE_TTL', 3600), // 1 hour
        ],
        
        // How to handle IPs with bad reputation: 'log', 'block', 'ignore'
        'fail_mode' => env('SECURITY_SHIELD_IP_FAIL_MODE', 'log'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Suspicious Behavior Detection & Throttling
    |--------------------------------------------------------------------------
    |
    | Score-based firewall that tracks suspicious behavior and blocks IPs
    | that exceed the threshold. Uses Redis for distributed tracking.
    |
    */

    'suspicious_behavior' => [
        'enabled' => env('SECURITY_SHIELD_BEHAVIOR', true),
        'store' => 'redis', // Redis recommended for multi-server setups
        'score_threshold' => env('SECURITY_SHIELD_BEHAVIOR_THRESHOLD', 100),
        'decay_seconds' => env('SECURITY_SHIELD_BEHAVIOR_DECAY', 600), // 10 minutes
        
        // Point values for different suspicious behaviors
        'weights' => [
            'failed_login' => 30,
            'too_many_requests' => 10,
            '4xx_error' => 5,
            '5xx_error' => 10,
            'suspicious_path' => 20,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Headers
    |--------------------------------------------------------------------------
    |
    | Automatically add security headers to all responses to harden against
    | common web vulnerabilities.
    |
    */

    'headers' => [
        'enabled' => env('SECURITY_SHIELD_HEADERS', true),
        
        'hsts' => [
            'enabled' => true,
            'max_age' => 31536000, // 1 year
            'include_subdomains' => true,
            'preload' => true,
        ],
        
        'csp' => [
            'enabled' => true,
            'policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; object-src 'none';",
        ],
        
        'frame_options' => 'DENY', // DENY, SAMEORIGIN, or null to disable
        'referrer_policy' => 'no-referrer-when-downgrade',
        'x_content_type_options' => 'nosniff',
        'permissions_policy' => "geolocation=(), microphone=(), camera=()",
    ],

    /*
    |--------------------------------------------------------------------------
    | Advanced Token-Based Session Management
    |--------------------------------------------------------------------------
    |
    | Optional feature for enhanced session security with token hashing,
    | rotation, and device tracking. Disabled by default.
    |
    */

    'tokens' => [
        'enabled' => env('SECURITY_SHIELD_TOKENS', false),
        'hash_algo' => 'sha256',
        'rotate_on_use' => true,
        'expiration_minutes' => 60 * 24 * 30, // 30 days
        'single_session_per_user' => false, // Force logout from other devices
    ],

];

