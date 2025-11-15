# ⚡ Quick Start Guide

## 🚀 Get Started in 5 Minutes

### Step 1: Add the Package (30 seconds)

Edit `laravel-app/composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../packages/laravel-aegis"
    }
  ]
}
```

Add to the `require` section:
```json
"yourname/laravel-aegis": "*"
```

### Step 2: Install (1 minute)

```bash
cd laravel-app
composer update yourname/laravel-aegis
php artisan shield:install
```

**Say YES when prompted to run migrations.**

### Step 3: Configure (1 minute)

Add to `.env`:

```env
# Basic protection (enabled by default)
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_SANITIZE=true
SECURITY_SHIELD_HEADERS=true
SECURITY_SHIELD_BEHAVIOR=true

# Optional: IP reputation (requires API key from abuseipdb.com)
SECURITY_SHIELD_IP_REPUTATION=false
# ABUSEIPDB_API_KEY=your-key-here

# Optional: Advanced tokens
SECURITY_SHIELD_TOKENS=false
```

### Step 4: Add Security Log Channel (1 minute)

Edit `config/logging.php`, add to `channels` array:

```php
'security' => [
    'driver' => 'daily',
    'path' => storage_path('logs/security.log'),
    'level' => 'info',
    'days' => 90,
],
```

### Step 5: Test It! (2 minutes)

Create a test route in `routes/web.php`:

```php
Route::post('/test-security', function (Request $request) {
    return response()->json([
        'message' => 'Security Shield is protecting this route!',
        'sanitized_input' => $request->all(),
    ]);
});
```

Test with malicious input:

```bash
curl -X POST http://localhost:8000/test-security \
  -H "Content-Type: application/json" \
  -d '{"name": "<script>alert(\"xss\")</script>John Doe", "email": "test@example.com"}'
```

**Expected result:** The `<script>` tag will be removed from the response.

---

## ✅ You're Protected!

Your Laravel app now has:

- ✅ **XSS Protection** - All input automatically sanitized
- ✅ **Security Headers** - HSTS, CSP, X-Frame-Options, etc.
- ✅ **Behavior Throttling** - Bad actors get blocked automatically
- ✅ **Event Logging** - Security events logged to `storage/logs/security.log`

---

## 🎓 Learn More

- **Full Documentation**: See `README.md`
- **Integration Guide**: See `INTEGRATION.md`
- **Code Examples**: See `EXAMPLES.php`
- **Configuration**: See `config/aegis.php`

---

## 🔧 Common Tasks

### Disable Auto-Middleware

```env
SECURITY_SHIELD_AUTO_MIDDLEWARE=false
```

Then apply middleware manually:

```php
Route::middleware(['shield.sanitize'])->group(function () {
    // Your routes
});
```

### Enable IP Reputation

1. Get free API key: https://www.abuseipdb.com/
2. Add to `.env`:
```env
SECURITY_SHIELD_IP_REPUTATION=true
ABUSEIPDB_API_KEY=your-key-here
```

### Use Advanced Tokens

1. Enable in `.env`:
```env
SECURITY_SHIELD_TOKENS=true
```

2. Add trait to User model:
```php
use Aegis\\Traits\HasSecurityTokens;

class User extends Authenticatable {
    use HasSecurityTokens;
}
```

3. Use in your code:
```php
$token = $user->createSecurityToken();
$sessionToken = $user->validateSecurityToken($plainToken);
```

---

## 🆘 Need Help?

- Check `README.md` for detailed docs
- Check `INTEGRATION.md` for troubleshooting
- Check `EXAMPLES.php` for code samples
- Check `storage/logs/security.log` for security events

---

**Happy Securing! 🛡️**

