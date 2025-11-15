# Laravel Aegis 🛡️

[![Latest Version on Packagist](https://img.shields.io/packagist/v/warrigodson/laravel-aegis.svg?style=flat-square)](https://packagist.org/packages/warrigodson/laravel-aegis)
[![Total Downloads](https://img.shields.io/packagist/dt/warrigodson/laravel-aegis.svg?style=flat-square)](https://packagist.org/packages/warrigodson/laravel-aegis)
[![License](https://img.shields.io/packagist/l/warrigodson/laravel-aegis.svg?style=flat-square)](https://packagist.org/packages/warrigodson/laravel-aegis)

**Enterprise-grade security shield for Laravel applications.** Laravel Aegis provides drop-in protection against XSS attacks, implements security headers, client fingerprinting, intelligent rate limiting, and advanced token management.

## 🌟 Features

- **🔒 XSS Protection** - Automatic input sanitization with configurable rules
- **🛡️ Security Headers** - CSP, HSTS, X-Frame-Options, and more
- **👤 Client Fingerprinting** - JA3/JA4 TLS fingerprinting for bot detection
- **⚡ Rate Limiting** - Intelligent throttling with suspicious behavior detection
- **🔑 Token Management** - Secure session tokens with device tracking
- **📍 IP Reputation** - Real-time IP scoring and blocking
- **📊 Security Events** - Comprehensive logging and monitoring
- **🎯 Facade API** - Clean, fluent interface for all features
- **⚙️ Auto-Configuration** - Zero-config defaults with full customization

## 📋 Requirements

- PHP 8.1 or higher
- Laravel 10.x, 11.x, or 12.x

## 🚀 Installation

Install via Composer:

```bash
composer require warrigodson/laravel-aegis
```

Publish configuration and migrations:

```bash
php artisan aegis:install
```

Run migrations:

```bash
php artisan migrate
```

That's it! Aegis is now protecting your application with sensible defaults.

## 📚 Quick Start

### Using the Facade

```php
use Aegis\Facades\Aegis;

// Sanitize user input
$clean = Aegis::sanitize($request->input('content'));

// Sanitize arrays
$cleanData = Aegis::sanitize([
    'name' => '<script>XSS</script>John',
    'email' => 'user@example.com'
]);

// Check IP reputation
if (Aegis::shouldBlockIp($request->ip())) {
    abort(403, 'Your IP has been blocked');
}

// Create secure tokens
$token = Aegis::createToken($user, 'Mobile App', 3600);

// Validate tokens
$sessionToken = Aegis::validateToken($user, $token);

// Log security events
Aegis::logSecurityEvent('SUSPICIOUS_LOGIN', [
    'ip' => $request->ip(),
    'user_id' => $user->id
]);

// Get recent security events
$events = Aegis::getRecentSecurityEvents(10);
```

### Automatic Protection

Aegis automatically protects your application through middleware:

- **Input Sanitization** - All request inputs are sanitized
- **Security Headers** - Proper headers added to all responses
- **Rate Limiting** - Suspicious behavior is throttled
- **IP Blocking** - Malicious IPs are automatically blocked

### Manual Middleware Usage

You can also apply middleware manually:

```php
Route::middleware(['aegis.sanitize'])->group(function () {
    Route::post('/api/data', [DataController::class, 'store']);
});

Route::middleware(['aegis.headers'])->group(function () {
    Route::get('/secure-page', [PageController::class, 'show']);
});
```

## ⚙️ Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=config
```

Configuration file: `config/aegis.php`

### Key Configuration Options

```php
return [
    // Enable/disable the package
    'enabled' => env('AEGIS_ENABLED', true),

    // Auto-inject middleware
    'auto_middleware' => [
        'enabled' => true,
        'groups' => ['web', 'api'],
    ],

    // XSS Protection
    'xss' => [
        'enabled' => true,
        'allowed_tags' => '<p><br><strong><em><ul><ol><li><a>',
        'allowed_protocols' => ['http', 'https', 'mailto'],
    ],

    // Security Headers
    'headers' => [
        'csp' => "default-src 'self'; script-src 'self' 'unsafe-inline'",
        'hsts' => 'max-age=31536000; includeSubDomains',
        'x_frame_options' => 'DENY',
        'x_content_type_options' => 'nosniff',
    ],

    // Rate Limiting
    'rate_limiting' => [
        'enabled' => true,
        'max_attempts' => 60,
        'decay_minutes' => 1,
    ],

    // IP Reputation
    'ip_reputation' => [
        'enabled' => true,
        'block_threshold' => 80,
        'api_key' => env('IPQUALITYSCORE_API_KEY'),
    ],

    // Token Management
    'tokens' => [
        'expiry' => 3600, // 1 hour
        'max_per_user' => 5,
    ],
];
```

## 🔧 Advanced Usage

See [USAGE.md](USAGE.md) for comprehensive documentation.

## 🎯 Middleware Reference

| Middleware | Alias | Description |
|------------|-------|-------------|
| `Aegis\Middleware\SanitizeInput` | `aegis.sanitize` | Sanitizes all request inputs |
| `Aegis\Middleware\SecureHeaders` | `aegis.headers` | Adds security headers |
| `Aegis\Middleware\CheckIpReputation` | `aegis.ip` | Blocks malicious IPs |
| `Aegis\Middleware\SuspiciousBehaviorThrottle` | `aegis.throttle` | Rate limits suspicious activity |
| `Aegis\Middleware\LogFingerprint` | `aegis.fingerprint` | Logs client fingerprints |

## 📖 Facade Methods

### Input Sanitization
- `Aegis::sanitize($input, $options = [])` - Sanitize string, array, or Request

### Security Headers
- `Aegis::applyHeaders($response, $override = [])` - Apply security headers

### Token Management
- `Aegis::createToken($user, $device = null, $ttl = null)` - Create token
- `Aegis::validateToken($user, $token)` - Validate token
- `Aegis::revokeToken($token)` - Revoke specific token
- `Aegis::revokeAllTokens($user)` - Revoke all user tokens

### IP Reputation
- `Aegis::ipScore($ip)` - Get IP reputation score
- `Aegis::shouldBlockIp($ip)` - Check if IP should be blocked

### Behavior Tracking
- `Aegis::addBehaviorScore($ip, $reason)` - Add suspicious points
- `Aegis::isBlocked($ip)` - Check if IP is blocked
- `Aegis::resetBehaviorScore($ip)` - Reset score

### Rate Limiting
- `Aegis::isRateLimited($key, $maxAttempts, $decayMinutes)` - Check rate limit
- `Aegis::getRateLimitRemaining($key, $maxAttempts, $decayMinutes)` - Get remaining attempts

### Fingerprinting
- `Aegis::extractFingerprint($request)` - Extract client fingerprint
- `Aegis::logFingerprint($request)` - Log fingerprint

### Security Events
- `Aegis::logSecurityEvent($type, $data = [])` - Log event
- `Aegis::getRecentSecurityEvents($limit = 100)` - Get recent events

### CORS
- `Aegis::checkOrigin($origin)` - Check if origin is allowed
- `Aegis::getAllowedDomains()` - Get allowed domains list

## 🧪 Testing

Run the test suite:

```bash
composer test
```

## 📝 Changelog

Please see [CHANGELOG](docs/CHANGELOG.md) for more information on what has changed recently.

## 🤝 Contributing

Contributions are welcome! Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## 🔒 Security Vulnerabilities

If you discover a security vulnerability, please send an email to contact@warrigodson.com.

## 📄 License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

## 💡 Credits

- **Warren Godson** - Author and Maintainer
- Built with ❤️ for the Laravel community

## 🌐 Links

- [GitHub Repository](https://github.com/WarriGodson/laravel-aegis)
- [Issue Tracker](https://github.com/WarriGodson/laravel-aegis/issues)
- [Packagist](https://packagist.org/packages/warrigodson/laravel-aegis)

---

**Laravel Aegis** - Your application's security shield 🛡️

