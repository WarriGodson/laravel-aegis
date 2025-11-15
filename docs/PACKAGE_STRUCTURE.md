# Package Structure Overview

## Directory Structure

```
laravel-aegis/
├── src/                          # Source code
│   ├── Console/                  # Artisan commands
│   │   └── InstallAegisCommand.php
│   ├── Events/                   # Event classes
│   │   ├── IpBlocked.php
│   │   └── SuspiciousBehaviorDetected.php
│   ├── Facades/                  # Facade classes
│   │   └── Aegis.php
│   ├── Middleware/               # HTTP middleware
│   │   ├── CheckIpReputation.php
│   │   ├── LogFingerprint.php
│   │   ├── SanitizeInput.php
│   │   ├── SecureHeaders.php
│   │   └── SuspiciousBehaviorThrottle.php
│   ├── Models/                   # Eloquent models
│   │   ├── SecurityEvent.php
│   │   └── SessionToken.php
│   ├── Services/                 # Service classes
│   │   ├── IpReputationService.php
│   │   ├── SuspiciousBehaviorService.php
│   │   └── TokenService.php
│   ├── Traits/                   # Model traits
│   │   └── HasSecurityTokens.php
│   ├── AegisManager.php # Central manager
│   └── AegisServiceProvider.php # Service provider
├── config/                       # Configuration files
│   └── aegis.php
├── database/                     # Database files
│   └── migrations/               # Migration files
│       ├── 2025_01_01_000000_create_security_events_table.php
│       └── 2025_01_01_000001_create_session_tokens_table.php
├── docs/                         # Documentation
│   ├── CHANGELOG.md
│   ├── EXAMPLES.php
│   ├── FACADE_EXAMPLES.php
│   ├── FACADE_IMPLEMENTATION.md
│   ├── FACADE_REFERENCE.md
│   ├── INDEX.md
│   ├── INTEGRATION.md
│   ├── QUICKSTART.md
│   ├── SUMMARY.md
│   ├── TESTING_RESULTS.md
│   └── VERIFICATION.md
├── tests/                        # Test files
│   ├── Feature/                  # Feature tests
│   │   ├── SanitizeInputTest.php
│   │   └── AegisFacadeTest.php
│   ├── Unit/                     # Unit tests
│   │   ├── IpReputationServiceTest.php
│   │   └── SuspiciousBehaviorServiceTest.php
│   ├── Fixtures/                 # Test fixtures
│   │   └── User.php
│   └── database/migrations/      # Test migrations
│       └── 2024_01_01_000000_create_users_table.php
├── .gitignore                    # Git ignore rules
├── CONTRIBUTING.md               # Contribution guide
├── composer.json                 # Package manifest
├── LICENSE                       # MIT License
├── phpunit.xml                   # PHPUnit configuration
└── README.md                     # Main documentation
```

## Installation

### Via Composer (Production)

```bash
composer require warrigodson/laravel-aegis
php artisan shield:install
```

### For Development

```bash
git clone https://github.com/warrigodson/laravel-aegis.git
cd laravel-aegis
composer install
vendor/bin/phpunit
```

## Published Files

After running `php artisan shield:install`, the following files are published to your Laravel app:

### Configuration
- `config/aegis.php` - Complete configuration file

### Migrations
- `database/migrations/xxxx_xx_xx_xxxxxx_create_security_events_table.php`
- `database/migrations/xxxx_xx_xx_xxxxxx_create_session_tokens_table.php`

## Auto-Registered Components

### Service Provider
- `Aegis\\AegisServiceProvider` (auto-discovered)

### Facade
- `Aegis` → `Aegis\\Facades\Aegis`

### Middleware Aliases
- `shield.sanitize` → `Aegis\\Middleware\SanitizeInput`
- `shield.headers` → `Aegis\\Middleware\SecureHeaders`
- `shield.ip` → `Aegis\\Middleware\CheckIpReputation`
- `shield.behavior` → `Aegis\\Middleware\SuspiciousBehaviorThrottle`
- `shield.fingerprint` → `Aegis\\Middleware\LogFingerprint`

### Artisan Commands
- `php artisan shield:install` - Install package (publish config & migrations)

## Core Components

### 1. AegisManager
Central orchestrator providing programmatic API access to all security features.

**Location:** `src/AegisManager.php`

**Methods:** 12 public methods for sanitization, headers, behavior scoring, fingerprinting, IP reputation, and tokens.

### 2. Service Provider
Registers services, publishes assets, loads migrations, and auto-injects middleware.

**Location:** `src/AegisServiceProvider.php`

**Responsibilities:**
- Register singleton services
- Merge configuration
- Load migrations
- Publish assets
- Register commands
- Auto-inject middleware
- Register facade

### 3. Middleware
Five middleware classes for automatic protection:

1. **SanitizeInput** - XSS protection via input sanitization
2. **SecureHeaders** - Inject security headers (HSTS, CSP, etc.)
3. **CheckIpReputation** - Block malicious IPs via AbuseIPDB
4. **SuspiciousBehaviorThrottle** - Score-based firewall
5. **LogFingerprint** - TLS fingerprint logging (JA3/JA4)

### 4. Services
Three service classes for core business logic:

1. **IpReputationService** - AbuseIPDB integration
2. **SuspiciousBehaviorService** - Redis-based behavior scoring
3. **TokenService** - Token generation, hashing, validation

### 5. Models
Two Eloquent models:

1. **SecurityEvent** - Stores security events (IP blocks, etc.)
2. **SessionToken** - Stores hashed user tokens with metadata

### 6. Traits
One model trait:

**HasSecurityTokens** - Add to User model for token relationship methods

### 7. Events
Two event classes:

1. **IpBlocked** - Fired when IP is blocked
2. **SuspiciousBehaviorDetected** - Fired on suspicious activity

### 8. Facade
One facade for elegant static API access:

**Aegis** - Provides 12 methods for all features

## Package Metadata

- **Name:** warrigodson/laravel-aegis
- **Type:** library
- **License:** MIT
- **PHP:** ^8.1
- **Laravel:** ^10.0 | ^11.0 | ^12.0
- **Dependencies:** guzzlehttp/guzzle ^7.0
- **Namespace:** Aegis\\

## Testing

### Run All Tests
```bash
vendor/bin/phpunit
```

### Run Specific Test
```bash
vendor/bin/phpunit --filter SanitizeInputTest
```

### Test Coverage
- Feature tests: 2 files
- Unit tests: 2 files
- Total test methods: 16+
- Code coverage: Middleware, Services, Facade, Manager

## Configuration

### Environment Variables

All features can be controlled via `.env`:

```env
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_AUTO_MIDDLEWARE=true
SECURITY_SHIELD_SANITIZE=true
SECURITY_SHIELD_HEADERS=true
SECURITY_SHIELD_FINGERPRINT=true
SECURITY_SHIELD_IP_REPUTATION=false
SECURITY_SHIELD_BEHAVIOR=true
SECURITY_SHIELD_TOKENS=true
```

### Config File

Published to `config/aegis.php` with 200+ lines of documented options.

## Integration Points

### Automatic (Zero Config)
- Middleware auto-injected into `web` and `api` groups
- Service provider auto-discovered
- Facade auto-registered

### Manual (Opt-In)
- Disable auto-middleware: `SECURITY_SHIELD_AUTO_MIDDLEWARE=false`
- Apply middleware manually to specific routes
- Use facade methods in controllers, jobs, commands

### Events
Listen to security events:

```php
Event::listen(IpBlocked::class, function ($event) {
    // Custom logic
});
```

## Dependencies

### Required
- **PHP 8.1+** - Modern PHP features
- **illuminate/support** - Laravel framework
- **guzzlehttp/guzzle** - HTTP client for AbuseIPDB

### Optional
- **Redis** - For behavior throttling
- **predis/predis** - Redis client (if phpredis not installed)

### Dev Dependencies
- **orchestra/testbench** - Package testing
- **phpunit/phpunit** - Testing framework

## Publishing to Packagist

1. Create GitHub repository: `github.com/warrigodson/laravel-aegis`
2. Push code to GitHub
3. Submit to Packagist: `packagist.org/packages/submit`
4. Enable auto-update hook in GitHub
5. Tag releases: `git tag v1.0.0 && git push --tags`

## Version History

- **v1.0.0** - Initial release
  - Core middleware (5)
  - Facade API (12 methods)
  - Manager layer
  - Events (2)
  - Models (2)
  - Comprehensive tests
  - Full documentation

## Support

- **Issues:** github.com/warrigodson/laravel-aegis/issues
- **Security:** security@warrigodson.com
- **Documentation:** See `docs/` directory
- **License:** MIT (see LICENSE file)

---

**Package maintained by Warren Godson**

