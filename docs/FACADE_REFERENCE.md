# Aegis Facade API Reference

The `Aegis` facade provides programmatic access to all security features. Use it in controllers, jobs, event listeners, Artisan commands, and anywhere else you need security functionality.

## Quick Reference

```php
use Aegis\\Facades\Aegis;

// Input Sanitization
Aegis::sanitize($input, $options = [])

// Security Headers
Aegis::applyHeaders($response, $override = [])

// Behavior Scoring (Redis)
Aegis::addBehaviorScore($ip, $reason)
Aegis::isBlocked($ip)
Aegis::resetBehaviorScore($ip)

// TLS Fingerprinting
Aegis::logFingerprint($request)
Aegis::extractFingerprint($request)

// IP Reputation
Aegis::ipScore($ip)
Aegis::shouldBlockIp($ip)

// Security Tokens
Aegis::createToken($user)
Aegis::validateToken($user, $token)
Aegis::revokeAllTokens($user)
```

## Method Documentation

### 1. Input Sanitization

#### `sanitize(string|array|Request $input, array $options = []): string|array|Request`

Sanitize input to prevent XSS attacks. Supports strings, arrays, and Request objects.

**Parameters:**
- `$input` - String, array, or Illuminate\Http\Request object
- `$options` - Optional configuration:
  - `exclude_keys` - Array of keys to skip sanitization
  - `strict_mode` - Boolean for strict validation

**Returns:** Sanitized input of the same type

**Examples:**

```php
// String
$clean = Aegis::sanitize('<script>alert("xss")</script>Hello');
// Result: "Hello"

// Array
$clean = Aegis::sanitize([
    'name' => '<b>John</b>',
    'email' => 'test@example.com<script>',
]);
// Result: ['name' => '<b>John</b>', 'email' => 'test@example.com']

// Request object
Aegis::sanitize($request);
// Request data is sanitized in-place

// Custom options
$clean = Aegis::sanitize($data, [
    'exclude_keys' => ['raw_html'],
    'strict_mode' => true,
]);
```

**Allowed HTML Tags:**
- `<b>`, `<i>`, `<strong>`, `<em>`, `<u>`, `<br>`, `<p>`

All other tags are stripped. All remaining content is HTML-entity encoded.

---

### 2. Security Headers

#### `applyHeaders(Response $response, array $override = []): Response`

Apply security headers to a Symfony/Laravel response object.

**Parameters:**
- `$response` - Symfony\Component\HttpFoundation\Response
- `$override` - Optional header overrides:
  - `hsts` - Strict-Transport-Security value
  - `csp` - Content-Security-Policy value
  - `frame_options` - X-Frame-Options value
  - `x_content_type_options` - X-Content-Type-Options value
  - `referrer_policy` - Referrer-Policy value
  - `permissions_policy` - Permissions-Policy value

**Returns:** The response with headers applied

**Default Headers:**
- `Strict-Transport-Security: max-age=31536000; includeSubDomains; preload`
- `Content-Security-Policy: default-src 'self'; ...`
- `X-Frame-Options: DENY`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`

**Examples:**

```php
// Apply default headers
$response = response()->json(['data' => 'value']);
return Aegis::applyHeaders($response);

// Override specific headers
return Aegis::applyHeaders($response, [
    'csp' => "default-src 'self'; script-src 'self' cdn.example.com",
    'frame_options' => 'SAMEORIGIN',
]);
```

---

### 3. Behavior Scoring

**Requires:** Redis connection configured

#### `addBehaviorScore(string $ip, string $reason): int`

Add suspicious behavior points to an IP address.

**Parameters:**
- `$ip` - IP address string
- `$reason` - Reason key (must match config weights):
  - `failed_login` (default: 10 points)
  - `4xx_error` (default: 5 points)
  - `5xx_error` (default: 2 points)
  - `rate_limit` (default: 15 points)

**Returns:** New total score for the IP

**Example:**

```php
$score = Aegis::addBehaviorScore('192.168.1.100', 'failed_login');
// Returns: 10 (if first offense)

if ($score > 50) {
    Log::warning('High suspicious score', ['ip' => '192.168.1.100', 'score' => $score]);
}
```

#### `isBlocked(string $ip): bool`

Check if an IP is blocked due to high suspicious behavior score.

**Parameters:**
- `$ip` - IP address string

**Returns:** True if score >= threshold (default: 100), false otherwise

**Example:**

```php
if (Aegis::isBlocked($request->ip())) {
    abort(403, 'Too many suspicious activities');
}
```

#### `resetBehaviorScore(string $ip): void`

Clear the suspicious behavior score for an IP.

**Parameters:**
- `$ip` - IP address string

**Example:**

```php
// After successful login
Aegis::resetBehaviorScore($request->ip());
```

---

### 4. TLS Fingerprinting

#### `logFingerprint(Request $request): void`

Log JA3/JA4 fingerprint data to the configured log channel.

**Parameters:**
- `$request` - Illuminate\Http\Request object

**Logged Data:**
- JA3 hash (from `X-Client-JA3` header)
- JA4 hash (from `X-Client-JA4` header)
- IP address
- User agent
- Request path
- Request method

**Example:**

```php
Aegis::logFingerprint($request);
// Logs to 'security' channel
```

#### `extractFingerprint(Request $request): array`

Extract fingerprint data without logging.

**Parameters:**
- `$request` - Illuminate\Http\Request object

**Returns:** Array with keys:
- `ja3` - JA3 fingerprint hash or null
- `ja4` - JA4 fingerprint hash or null
- `ip` - Client IP address
- `ua` - User agent string
- `path` - Request path
- `method` - HTTP method

**Example:**

```php
$fingerprint = Aegis::extractFingerprint($request);

if ($this->isKnownThreat($fingerprint['ja3'])) {
    abort(403);
}
```

---

### 5. IP Reputation

**Requires:** AbuseIPDB API key in `ABUSEIPDB_API_KEY` env variable

#### `ipScore(string $ip): int|null`

Get the abuse confidence score for an IP from AbuseIPDB.

**Parameters:**
- `$ip` - IP address string

**Returns:** 
- Integer 0-100 (abuse confidence score)
- `null` if API is disabled, request fails, or IP is whitelisted

**Example:**

```php
$score = Aegis::ipScore('1.2.3.4');

if ($score !== null && $score > 80) {
    Log::warning('High-risk IP detected', ['ip' => '1.2.3.4', 'score' => $score]);
}
```

#### `shouldBlockIp(string $ip): bool`

Determine if an IP should be blocked based on reputation score.

**Parameters:**
- `$ip` - IP address string

**Returns:** True if IP should be blocked, false otherwise

**Blocking Logic:**
- Score >= configured threshold (default: 80)
- Respects whitelist from config
- Returns false if API is unavailable (fail-open by default)

**Example:**

```php
if (Aegis::shouldBlockIp($request->ip())) {
    abort(403, 'Access denied due to IP reputation');
}
```

---

### 6. Security Tokens

**Requires:** 
- `session_tokens` migration run
- User model with `HasSecurityTokens` trait

#### `createToken($user): string`

Generate a new security token for a user.

**Parameters:**
- `$user` - User model instance (must use HasSecurityTokens trait)

**Returns:** Plain 64-character token string

**Important:** Store the returned token securely - it cannot be retrieved later. Only the hash is stored in the database.

**Token Properties:**
- 64 random characters
- Hashed with SHA-256 before storage
- Includes IP address, user agent, timestamps
- Expires after configured duration (default: 30 days)

**Example:**

```php
$token = Aegis::createToken($user);

// CRITICAL: Give this token to the user NOW
// It will not be retrievable after this response
return response()->json([
    'token' => $token,
    'message' => 'Save this token - it will not be shown again',
]);
```

#### `validateToken($user, string $token): SessionToken|null`

Validate a security token for a user.

**Parameters:**
- `$user` - User model instance
- `$token` - Plain token string

**Returns:**
- `SessionToken` model instance if valid
- `null` if invalid or expired

**Side Effects:**
- Updates `last_used_at` timestamp
- Updates `ip_address` and `user_agent` metadata
- May delete other tokens if `single_session_per_user` is enabled

**Example:**

```php
$sessionToken = Aegis::validateToken($user, $plainToken);

if (!$sessionToken) {
    abort(401, 'Invalid or expired token');
}

// Token is valid - proceed with request
Log::info('Token validated', [
    'user_id' => $user->id,
    'token_id' => $sessionToken->id,
    'last_used' => $sessionToken->last_used_at,
]);
```

#### `revokeAllTokens($user): void`

Revoke all security tokens for a user.

**Parameters:**
- `$user` - User model instance

**Use Cases:**
- "Logout from all devices" functionality
- Password reset
- Security breach response
- Account suspension

**Example:**

```php
// Force logout from all devices
Aegis::revokeAllTokens($user);

return response()->json([
    'message' => 'All sessions have been terminated. Please log in again.',
]);
```

---

## Configuration

All facade methods respect the configuration in `config/aegis.php` and `.env` variables.

**Key Environment Variables:**

```env
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_SANITIZE=true
SECURITY_SHIELD_HEADERS=true
SECURITY_SHIELD_FINGERPRINT=true
SECURITY_SHIELD_LOG_CHANNEL=security

# IP Reputation
SECURITY_SHIELD_IP_REPUTATION=false
ABUSEIPDB_API_KEY=your-key-here
SECURITY_SHIELD_IP_MIN_SCORE=80

# Behavior Throttling
SECURITY_SHIELD_BEHAVIOR=true
SECURITY_SHIELD_BEHAVIOR_THRESHOLD=100
REDIS_CLIENT=predis

# Tokens
SECURITY_SHIELD_TOKENS=true
```

---

## Error Handling

All facade methods are designed to fail gracefully:

- **IP Reputation:** Returns `null` or `false` if API fails
- **Behavior Scoring:** Requires Redis; throws exception if unavailable
- **Token Operations:** Return `null` for invalid tokens
- **Sanitization:** Always returns sanitized output (never fails)
- **Headers:** Silently skips disabled headers

**Best Practice:** Always check return values for `null` before proceeding.

---

## Performance Considerations

- **Sanitization:** O(n) complexity for arrays; fast for strings
- **IP Reputation:** Cached for 1 hour by default (configurable)
- **Behavior Scoring:** Redis operations are fast (<1ms)
- **Token Validation:** Single database query with index on `token_hash`
- **Headers:** Minimal overhead (<0.1ms per response)

---

## Security Notes

1. **Never log plain tokens** - Only store/transmit hashed versions
2. **Sanitize before storage** - Not after retrieval
3. **Validate tokens on every request** - Don't cache validation results
4. **Monitor behavior scores** - Alert on high scores before blocking
5. **Whitelist known IPs** - Prevent false positives from IP reputation checks

---

## Testing

The facade is fully testable using Laravel's testing utilities:

```php
use Aegis\\Facades\Aegis;

public function test_it_sanitizes_input()
{
    $result = Aegis::sanitize('<script>xss</script>Hello');
    
    $this->assertStringNotContainsString('<script>', $result);
    $this->assertStringContainsString('Hello', $result);
}

public function test_it_applies_headers()
{
    $response = response()->json(['data' => 'test']);
    Aegis::applyHeaders($response);
    
    $this->assertTrue($response->headers->has('Strict-Transport-Security'));
}
```

---

## Comparison: Facade vs. Trait vs. Middleware

| Feature | Facade | HasSecurityTokens Trait | Middleware |
|---------|--------|------------------------|------------|
| Input Sanitization | ✅ Manual | ❌ | ✅ Automatic |
| Security Headers | ✅ Manual | ❌ | ✅ Automatic |
| Token Management | ✅ Yes | ✅ Yes | ❌ |
| IP Reputation | ✅ Yes | ❌ | ✅ Automatic |
| Behavior Scoring | ✅ Manual | ❌ | ✅ Automatic |
| Fingerprinting | ✅ Manual | ❌ | ✅ Automatic |
| **Use When** | Custom logic | User tokens | Auto-protect routes |

**Recommendation:** Use middleware for automatic protection, facade for custom logic, trait for user token relationships.

---

## Full Method Signatures

```php
namespace Aegis\\Facades;

class Aegis extends Facade
{
    public static function sanitize(
        string|array|Request $input,
        array $options = []
    ): string|array|Request;

    public static function applyHeaders(
        Response $response,
        array $override = []
    ): Response;

    public static function addBehaviorScore(
        string $ip,
        string $reason
    ): int;

    public static function isBlocked(string $ip): bool;

    public static function resetBehaviorScore(string $ip): void;

    public static function logFingerprint(Request $request): void;

    public static function extractFingerprint(Request $request): array;

    public static function ipScore(string $ip): ?int;

    public static function shouldBlockIp(string $ip): bool;

    public static function createToken($user): string;

    public static function validateToken(
        $user,
        string $token
    ): ?SessionToken;

    public static function revokeAllTokens($user): void;
}
```

---

## See Also

- [README.md](README.md) - Installation and overview
- [QUICKSTART.md](QUICKSTART.md) - Get started in 5 minutes
- [FACADE_EXAMPLES.php](FACADE_EXAMPLES.php) - Real-world code examples
- [config/aegis.php](config/aegis.php) - Configuration reference

