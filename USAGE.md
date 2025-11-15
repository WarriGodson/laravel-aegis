# Laravel Aegis - Complete Usage Guide

This guide provides comprehensive documentation for all features and capabilities of Laravel Aegis.

## Table of Contents

- [Installation](#installation)
- [Configuration](#configuration)
- [XSS Protection](#xss-protection)
- [Security Headers](#security-headers)
- [Token Management](#token-management)
- [IP Reputation](#ip-reputation)
- [Rate Limiting](#rate-limiting)
- [Client Fingerprinting](#client-fingerprinting)
- [Security Events](#security-events)
- [Middleware](#middleware)
- [Facade API](#facade-api)
- [Advanced Topics](#advanced-topics)

---

## Installation

### Step 1: Install Package

```bash
composer require warrigodson/laravel-aegis
```

### Step 2: Publish Assets

```bash
php artisan aegis:install
```

This command will:
- Publish `config/aegis.php` configuration file
- Publish database migrations
- Display setup instructions

### Step 3: Run Migrations

```bash
php artisan migrate
```

This creates the following tables:
- `session_tokens` - Secure token storage
- `aegis_events` - Security event logs

### Step 4: Configure Environment

Add to your `.env` file:

```env
# Enable/disable Aegis
AEGIS_ENABLED=true

# IP Reputation API (optional)
IPQUALITYSCORE_API_KEY=your_api_key_here

# Rate Limiting
AEGIS_RATE_LIMIT_ENABLED=true
AEGIS_MAX_ATTEMPTS=60
AEGIS_DECAY_MINUTES=1
```

---

## Configuration

The configuration file `config/aegis.php` controls all aspects of Aegis.

### Enable/Disable Package

```php
'enabled' => env('AEGIS_ENABLED', true),
```

### Auto-Middleware Injection

```php
'auto_middleware' => [
    'enabled' => true,
    'groups' => ['web', 'api'],
],
```

When enabled, Aegis automatically injects its middleware into specified route groups.

### XSS Protection

```php
'xss' => [
    'enabled' => true,
    'allowed_tags' => '<p><br><strong><em><ul><ol><li><a>',
    'allowed_protocols' => ['http', 'https', 'mailto', 'tel'],
],
```

**Options:**
- `enabled` - Enable/disable XSS filtering
- `allowed_tags` - HTML tags that won't be stripped
- `allowed_protocols` - URL protocols that are safe

### Security Headers

```php
'headers' => [
    'csp' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'",
    'hsts' => 'max-age=31536000; includeSubDomains; preload',
    'x_frame_options' => 'DENY',
    'x_content_type_options' => 'nosniff',
    'x_xss_protection' => '1; mode=block',
    'referrer_policy' => 'strict-origin-when-cross-origin',
    'permissions_policy' => 'geolocation=(), microphone=(), camera=()',
],
```

### IP Reputation

```php
'ip_reputation' => [
    'enabled' => true,
    'block_threshold' => 80,
    'cache_ttl' => 3600,
    'api_key' => env('IPQUALITYSCORE_API_KEY'),
    'api_url' => 'https://ipqualityscore.com/api/json/ip',
],
```

**Options:**
- `block_threshold` - IPs with scores above this are blocked (0-100)
- `cache_ttl` - How long to cache IP scores (seconds)
- `api_key` - Your IPQualityScore API key (optional)

### Rate Limiting

```php
'rate_limiting' => [
    'enabled' => env('AEGIS_RATE_LIMIT_ENABLED', true),
    'max_attempts' => env('AEGIS_MAX_ATTEMPTS', 60),
    'decay_minutes' => env('AEGIS_DECAY_MINUTES', 1),
],
```

### Token Management

```php
'tokens' => [
    'expiry' => 3600, // 1 hour
    'max_per_user' => 5,
    'hash_algo' => 'sha256',
],
```

### Suspicious Behavior Detection

```php
'suspicious_behavior' => [
    'enabled' => true,
    'threshold' => 100,
    'decay_minutes' => 60,
    'events' => [
        'failed_login' => 20,
        'invalid_token' => 15,
        'rate_limit_exceeded' => 10,
        'xss_attempt' => 50,
        'sql_injection_attempt' => 75,
    ],
],
```

---

## XSS Protection

### Automatic Sanitization

All request inputs are automatically sanitized when the middleware is active:

```php
// Controller
public function store(Request $request)
{
    // All inputs are already sanitized
    $name = $request->input('name');
    $email = $request->input('email');
}
```

### Manual Sanitization

```php
use Aegis\Facades\Aegis;

// Sanitize string
$clean = Aegis::sanitize('<script>alert("XSS")</script>Hello World');
// Result: "Hello World"

// Sanitize array
$cleanData = Aegis::sanitize([
    'name' => '<script>XSS</script>John',
    'bio' => '<p>Hello <strong>World</strong></p>',
]);
// Result: ['name' => 'John', 'bio' => '<p>Hello <strong>World</strong></p>']

// Sanitize Request object
$request = Aegis::sanitize($request);
```

### Custom Sanitization Options

```php
$clean = Aegis::sanitize($input, [
    'allowed_tags' => '<b><i><u>',
    'allowed_protocols' => ['https'],
]);
```

### Disable for Specific Routes

```php
Route::withoutMiddleware('aegis.sanitize')->group(function () {
    Route::post('/admin/raw-html', [AdminController::class, 'store']);
});
```

---

## Security Headers

### Automatic Headers

All responses automatically receive security headers:

```
Content-Security-Policy: default-src 'self'
Strict-Transport-Security: max-age=31536000; includeSubDomains
X-Frame-Options: DENY
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
```

### Manual Header Application

```php
use Aegis\Facades\Aegis;

$response = response()->json($data);
$response = Aegis::applyHeaders($response);
```

### Override Headers

```php
$response = Aegis::applyHeaders($response, [
    'X-Frame-Options' => 'SAMEORIGIN',
    'Content-Security-Policy' => "default-src 'self' *.example.com",
]);
```

### Custom CSP

```php
// In config/aegis.php
'headers' => [
    'csp' => implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data: https:",
        "connect-src 'self' https://api.example.com",
    ]),
],
```

---

## Token Management

### Setup User Model

Add the `HasSecurityTokens` trait to your User model:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Aegis\Traits\HasSecurityTokens;

class User extends Authenticatable
{
    use HasSecurityTokens;
}
```

### Create Tokens

```php
use Aegis\Facades\Aegis;

// Create token with default expiry (1 hour)
$token = Aegis::createToken($user);

// Create token with custom expiry
$token = Aegis::createToken($user, 'Mobile App', 7200); // 2 hours

// Create token with device name
$token = Aegis::createToken($user, 'iPhone 14 Pro');
```

**Returns:** Plain-text token string (e.g., `"abc123def456..."`)

⚠️ **Important:** The plain token is only available once. Store it securely and transmit over HTTPS.

### Validate Tokens

```php
// Validate token
$sessionToken = Aegis::validateToken($user, $token);

if ($sessionToken) {
    // Token is valid
    echo "Device: " . $sessionToken->device_name;
    echo "Expires: " . $sessionToken->expires_at;
    echo "Last Used: " . $sessionToken->last_used_at;
} else {
    // Invalid or expired token
    return response('Unauthorized', 401);
}
```

### Token Validation in Middleware

```php
public function handle(Request $request, Closure $next)
{
    $token = $request->bearerToken();
    $user = auth()->user();
    
    $sessionToken = Aegis::validateToken($user, $token);
    
    if (!$sessionToken) {
        return response()->json(['error' => 'Invalid token'], 401);
    }
    
    return $next($request);
}
```

### Revoke Tokens

```php
// Revoke specific token
Aegis::revokeToken($token);

// Revoke all user tokens (logout from all devices)
Aegis::revokeAllTokens($user);

// Using trait methods
$user->tokens()->delete(); // Delete all tokens
$user->tokens()->where('device_name', 'Mobile App')->delete(); // Delete specific
```

### Token Lifecycle Example

```php
// Login controller
public function login(Request $request)
{
    if (Auth::attempt($request->only('email', 'password'))) {
        $user = Auth::user();
        $token = Aegis::createToken($user, $request->userAgent(), 86400); // 24 hours
        
        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }
    
    return response()->json(['error' => 'Invalid credentials'], 401);
}

// API middleware
public function handle(Request $request, Closure $next)
{
    $token = $request->bearerToken();
    
    if (!$token) {
        return response()->json(['error' => 'Token required'], 401);
    }
    
    $user = User::find($request->user_id);
    $sessionToken = Aegis::validateToken($user, $token);
    
    if (!$sessionToken) {
        return response()->json(['error' => 'Invalid or expired token'], 401);
    }
    
    // Attach user to request
    $request->merge(['authenticated_user' => $user]);
    
    return $next($request);
}

// Logout controller
public function logout(Request $request)
{
    $token = $request->bearerToken();
    Aegis::revokeToken($token);
    
    return response()->json(['message' => 'Logged out successfully']);
}

// Logout from all devices
public function logoutAll(Request $request)
{
    $user = auth()->user();
    Aegis::revokeAllTokens($user);
    
    return response()->json(['message' => 'Logged out from all devices']);
}
```

---

## IP Reputation

### Check IP Score

```php
use Aegis\Facades\Aegis;

// Get IP reputation score (0-100, higher = more suspicious)
$score = Aegis::ipScore('192.168.1.1');

if ($score > 80) {
    // High-risk IP
    abort(403, 'Your IP has been flagged');
}
```

### Block Malicious IPs

```php
// Check if IP should be blocked
if (Aegis::shouldBlockIp($request->ip())) {
    return response('Access denied', 403);
}
```

### Behavior Scoring

```php
// Add suspicious behavior points
Aegis::addBehaviorScore($request->ip(), 'Failed login attempt');

// Check if IP is blocked
if (Aegis::isBlocked($request->ip())) {
    abort(403);
}

// Reset behavior score (e.g., after successful login)
Aegis::resetBehaviorScore($request->ip());
```

### IP Reputation in Authentication

```php
public function login(Request $request)
{
    // Check IP reputation before login
    if (Aegis::shouldBlockIp($request->ip())) {
        Aegis::logSecurityEvent('BLOCKED_LOGIN_ATTEMPT', [
            'ip' => $request->ip(),
            'email' => $request->input('email'),
        ]);
        
        return response()->json(['error' => 'Access denied'], 403);
    }
    
    if (Auth::attempt($request->only('email', 'password'))) {
        // Reset suspicious behavior on successful login
        Aegis::resetBehaviorScore($request->ip());
        
        $user = Auth::user();
        $token = Aegis::createToken($user);
        
        return response()->json(['token' => $token]);
    }
    
    // Add suspicious points on failed login
    Aegis::addBehaviorScore($request->ip(), 'Failed login attempt');
    
    return response()->json(['error' => 'Invalid credentials'], 401);
}
```

---

## Rate Limiting

### Basic Rate Limiting

```php
use Aegis\Facades\Aegis;

// Check if rate limited (key, max attempts, decay minutes)
if (Aegis::isRateLimited('api:user:' . $user->id, 100, 1)) {
    return response()->json(['error' => 'Too many requests'], 429);
}
```

### Get Remaining Attempts

```php
$remaining = Aegis::getRateLimitRemaining('api:user:' . $user->id, 100, 1);

return response()->json([
    'data' => $data,
    'rate_limit_remaining' => $remaining,
]);
```

### Rate Limiting by IP

```php
$key = 'login:' . $request->ip();

if (Aegis::isRateLimited($key, 5, 15)) {
    return response()->json([
        'error' => 'Too many login attempts. Try again in 15 minutes.'
    ], 429);
}
```

### API Rate Limiting Example

```php
public function index(Request $request)
{
    $user = auth()->user();
    $key = 'api:users:index:' . $user->id;
    
    // Allow 60 requests per minute
    if (Aegis::isRateLimited($key, 60, 1)) {
        return response()->json([
            'error' => 'Rate limit exceeded',
            'retry_after' => 60
        ], 429);
    }
    
    $remaining = Aegis::getRateLimitRemaining($key, 60, 1);
    
    return response()->json([
        'data' => User::paginate(20),
        'rate_limit' => [
            'limit' => 60,
            'remaining' => $remaining,
            'reset' => now()->addMinute()->timestamp,
        ]
    ]);
}
```

---

## Client Fingerprinting

### Extract Fingerprint

```php
use Aegis\Facades\Aegis;

$fingerprint = Aegis::extractFingerprint($request);

// Returns:
// [
//     'ja3' => 'abc123...',  // TLS fingerprint
//     'ja4' => 'xyz789...',  // Enhanced TLS fingerprint
//     'ip' => '192.168.1.1',
//     'ua' => 'Mozilla/5.0...',
//     'path' => '/api/login',
//     'method' => 'POST'
// ]
```

### Log Fingerprint

```php
// Automatically logs to configured channel
Aegis::logFingerprint($request);
```

### Detect Bots

```php
public function handle(Request $request, Closure $next)
{
    $fingerprint = Aegis::extractFingerprint($request);
    
    // Check for suspicious patterns
    if ($this->isSuspiciousFingerprint($fingerprint)) {
        Aegis::addBehaviorScore($request->ip(), 'Suspicious fingerprint detected');
        
        return response('Forbidden', 403);
    }
    
    return $next($request);
}

private function isSuspiciousFingerprint($fingerprint)
{
    // Implement your bot detection logic
    return empty($fingerprint['ja3']) && empty($fingerprint['ja4']);
}
```

---

## Security Events

### Log Events

```php
use Aegis\Facades\Aegis;

// Log custom security event
Aegis::logSecurityEvent('USER_LOGIN', [
    'user_id' => $user->id,
    'ip' => $request->ip(),
    'device' => $request->userAgent(),
]);

// Log with severity
Aegis::logSecurityEvent('ADMIN_ACCESS', [
    'user_id' => $user->id,
    'action' => 'deleted_user',
    'target_user_id' => $targetUser->id,
], 'high');
```

### Retrieve Events

```php
// Get recent events
$events = Aegis::getRecentSecurityEvents(50);

foreach ($events as $event) {
    echo $event->event_type;      // e.g., "USER_LOGIN"
    echo $event->severity;         // e.g., "medium"
    echo $event->ip_address;       // e.g., "192.168.1.1"
    echo json_decode($event->data); // Event metadata
    echo $event->created_at;       // Timestamp
}
```

### Event Types

Common event types logged by Aegis:

- `USER_LOGIN` - Successful login
- `FAILED_LOGIN` - Failed login attempt
- `TOKEN_CREATED` - Security token created
- `TOKEN_REVOKED` - Security token revoked
- `XSS_BLOCKED` - XSS attempt blocked
- `RATE_LIMIT_EXCEEDED` - Rate limit hit
- `IP_BLOCKED` - IP blocked due to reputation
- `SUSPICIOUS_BEHAVIOR` - Suspicious activity detected

### Custom Event Monitoring

```php
// In a scheduled job or monitoring service
$recentEvents = Aegis::getRecentSecurityEvents(100);

$failedLogins = $recentEvents->where('event_type', 'FAILED_LOGIN')->count();

if ($failedLogins > 50) {
    // Alert administrators
    Mail::to('admin@example.com')->send(new SecurityAlert($failedLogins));
}
```

---

## Middleware

### Available Middleware

1. **SanitizeInput** (`aegis.sanitize`)
2. **SecureHeaders** (`aegis.headers`)
3. **CheckIpReputation** (`aegis.ip`)
4. **SuspiciousBehaviorThrottle** (`aegis.throttle`)
5. **LogFingerprint** (`aegis.fingerprint`)

### Automatic Injection

By default, middleware is auto-injected into `web` and `api` groups:

```php
// config/aegis.php
'auto_middleware' => [
    'enabled' => true,
    'groups' => ['web', 'api'],
],
```

### Manual Application

```php
// Apply to specific routes
Route::middleware(['aegis.sanitize', 'aegis.headers'])->group(function () {
    Route::post('/api/users', [UserController::class, 'store']);
});

// Apply to route group
Route::prefix('admin')
    ->middleware(['aegis.ip', 'aegis.throttle'])
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
    });
```

### Disable Middleware

```php
// Disable specific middleware
Route::withoutMiddleware('aegis.sanitize')->post('/raw-data', ...);

// Disable all Aegis middleware
Route::withoutMiddleware([
    'aegis.sanitize',
    'aegis.headers',
    'aegis.ip',
    'aegis.throttle',
])->group(function () {
    // Routes without Aegis protection
});
```

---

## Facade API

The `Aegis` facade provides a clean interface to all features:

```php
use Aegis\Facades\Aegis;
```

### Complete Method Reference

#### Input Sanitization
```php
Aegis::sanitize($input, $options = [])
```

#### Security Headers
```php
Aegis::applyHeaders($response, $override = [])
```

#### Token Management
```php
Aegis::createToken($user, $device = null, $ttl = null)
Aegis::validateToken($user, $token)
Aegis::revokeToken($token)
Aegis::revokeAllTokens($user)
```

#### IP Reputation
```php
Aegis::ipScore($ip)
Aegis::shouldBlockIp($ip)
```

#### Behavior Tracking
```php
Aegis::addBehaviorScore($ip, $reason)
Aegis::isBlocked($ip)
Aegis::resetBehaviorScore($ip)
```

#### Rate Limiting
```php
Aegis::isRateLimited($key, $maxAttempts, $decayMinutes)
Aegis::getRateLimitRemaining($key, $maxAttempts, $decayMinutes)
```

#### Fingerprinting
```php
Aegis::extractFingerprint($request)
Aegis::logFingerprint($request)
```

#### Security Events
```php
Aegis::logSecurityEvent($type, $data = [], $severity = 'medium')
Aegis::getRecentSecurityEvents($limit = 100)
```

#### CORS
```php
Aegis::checkOrigin($origin)
Aegis::getAllowedDomains()
```

---

## Advanced Topics

### Custom Sanitization Rules

Create custom sanitization logic:

```php
use Aegis\Facades\Aegis;

class CustomSanitizer
{
    public function sanitizeUserInput($input)
    {
        // Custom sanitization
        $sanitized = Aegis::sanitize($input, [
            'allowed_tags' => '<p><br><strong><em><a>',
        ]);
        
        // Additional custom logic
        $sanitized = $this->removeEmojis($sanitized);
        $sanitized = $this->normalizeWhitespace($sanitized);
        
        return $sanitized;
    }
}
```

### Extending the Manager

Extend `AegisManager` with custom methods:

```php
namespace App\Services;

use Aegis\AegisManager as BaseManager;

class CustomAegisManager extends BaseManager
{
    public function customSecurityCheck($data)
    {
        // Your custom security logic
        return true;
    }
}

// Bind in service provider
$this->app->singleton('aegis', function ($app) {
    return new CustomAegisManager($app);
});
```

### Event Listeners

Listen to Aegis events:

```php
// Listen for IP blocks
Event::listen(IpBlocked::class, function ($event) {
    Log::alert('IP Blocked', [
        'ip' => $event->ip,
        'score' => $event->score,
    ]);
    
    // Notify administrators
    Mail::to('admin@example.com')->send(new IpBlockedAlert($event));
});

// Listen for suspicious behavior
Event::listen(SuspiciousBehaviorDetected::class, function ($event) {
    // Custom handling
});
```

### Database Cleanup

Clean old security events:

```php
// In a scheduled command
use Aegis\Models\AegisEvent;

// Delete events older than 30 days
AegisEvent::where('created_at', '<', now()->subDays(30))->delete();

// Or in a scheduled task
$schedule->command('aegis:clean-events --days=30')->daily();
```

### Performance Optimization

```php
// Cache IP reputation scores
'ip_reputation' => [
    'cache_ttl' => 3600, // Cache for 1 hour
],

// Limit event retention
$schedule->command('aegis:clean-events --days=7')->daily();
```

### Multi-Tenant Applications

```php
// Scope tokens by tenant
$token = Aegis::createToken($user, "Tenant {$tenant->id}");

// Tenant-specific rate limits
$key = "api:tenant:{$tenant->id}:user:{$user->id}";
Aegis::isRateLimited($key, 1000, 60);
```

---

## Best Practices

1. **Always use HTTPS** when transmitting tokens
2. **Store tokens securely** on the client side
3. **Rotate tokens regularly** for sensitive operations
4. **Monitor security events** for anomalies
5. **Customize CSP** based on your application needs
6. **Test rate limits** to find optimal values
7. **Keep IP reputation API** up to date
8. **Log critical security events** for audit trails
9. **Use fingerprinting** for bot detection
10. **Review configuration** periodically

---

## Troubleshooting

### Middleware Not Working

Check auto-injection settings in `config/aegis.php`:

```php
'auto_middleware' => [
    'enabled' => true,
    'groups' => ['web', 'api'],
],
```

### CSP Blocking Resources

Adjust CSP policy:

```php
'headers' => [
    'csp' => "default-src 'self'; script-src 'self' https://trusted-cdn.com",
],
```

### Rate Limiting Too Strict

Adjust limits:

```php
'rate_limiting' => [
    'max_attempts' => 100,  // Increase
    'decay_minutes' => 1,
],
```

### IP Reputation API Issues

Ensure API key is set:

```env
IPQUALITYSCORE_API_KEY=your_key_here
```

---

## Support

For issues, questions, or contributions:

- **GitHub Issues**: https://github.com/WarriGodson/laravel-aegis/issues
- **Email**: contact@warrigodson.com
- **Documentation**: https://github.com/WarriGodson/laravel-aegis

---

**Laravel Aegis** - Enterprise security made simple 🛡️
