# Integration Guide

## Adding Laravel Security Shield to Your Laravel App

### Step 1: Update Composer Configuration

Add this to your Laravel app's `composer.json` (located at `laravel-app/composer.json`):

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../packages/laravel-aegis"
    }
  ],
  "require": {
    "yourname/laravel-aegis": "*"
  }
}
```

### Step 2: Install the Package

```bash
cd laravel-app
composer update yourname/laravel-aegis
php artisan shield:install
```

### Step 3: Configure Redis (for Behavior Throttling)

Update `.env`:

```env
CACHE_DRIVER=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Step 4: Add Security Log Channel

In `config/logging.php`, add:

```php
'channels' => [
    // ... existing channels
    
    'security' => [
        'driver' => 'daily',
        'path' => storage_path('logs/security.log'),
        'level' => 'info',
        'days' => 90,
    ],
],
```

### Step 5: (Optional) Add AbuseIPDB API Key

Get a free API key from https://www.abuseipdb.com/ and add to `.env`:

```env
SECURITY_SHIELD_IP_REPUTATION=true
ABUSEIPDB_API_KEY=your-key-here
SECURITY_SHIELD_IP_FAIL_MODE=log
```

### Step 6: Test the Integration

Create a test route in `routes/web.php`:

```php
Route::post('/test-sanitize', function (Request $request) {
    return response()->json([
        'sanitized_input' => $request->all(),
    ]);
});
```

Test with curl:

```bash
curl -X POST http://localhost:8000/test-sanitize \
  -H "Content-Type: application/json" \
  -d '{"name": "<script>alert(\"xss\")</script>John Doe"}'
```

You should see the `<script>` tag removed in the response.

### Step 7: Add HasSecurityTokens to User Model

In `app/Models/User.php`:

```php
use Aegis\\Traits\HasSecurityTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasSecurityTokens;
    
    // ... rest of your model
}
```

Then enable tokens:

```env
SECURITY_SHIELD_TOKENS=true
```

## Verifying Installation

Run these commands to verify:

```bash
# Check if migrations exist
php artisan migrate:status

# View published config
cat config/aegis.php

# Test sanitization
php artisan tinker
>>> app(\Aegis\\Middleware\SanitizeInput::class)
```

## Next Steps

1. Review and customize `config/aegis.php`
2. Set up event listeners for `IpBlocked` and `SuspiciousBehaviorDetected`
3. Monitor `storage/logs/security.log` for security events
4. Consider adding Slack/email notifications for critical events

## Troubleshooting

**Redis connection error:**
```bash
# Make sure Redis is running
redis-cli ping
# Should return PONG
```

**Package not found:**
```bash
# Clear composer cache
composer clear-cache
composer update yourname/laravel-aegis
```

**Migrations failing:**
```bash
# Make sure you have a database configured
php artisan migrate:fresh
```

