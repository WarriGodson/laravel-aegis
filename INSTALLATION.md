# Installation Guide

## For End Users (Production)

### Step 1: Install Package

```bash
composer require warrigodson/laravel-aegis
```

### Step 2: Run Installer

```bash
php artisan shield:install
```

This will:
- Publish `config/aegis.php`
- Publish migration files to `database/migrations/`
- Prompt to run migrations

### Step 3: Configure (Optional)

Add to your `.env`:

```env
# Global
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_AUTO_MIDDLEWARE=true

# Features
SECURITY_SHIELD_SANITIZE=true
SECURITY_SHIELD_HEADERS=true
SECURITY_SHIELD_FINGERPRINT=true
SECURITY_SHIELD_IP_REPUTATION=false
SECURITY_SHIELD_BEHAVIOR=true
SECURITY_SHIELD_TOKENS=true

# IP Reputation (if enabled)
ABUSEIPDB_API_KEY=your-key-here
SECURITY_SHIELD_IP_MIN_SCORE=80

# Redis (for behavior throttling)
REDIS_CLIENT=predis
```

### Step 4: Add Trait to User Model (Optional)

For token features, add to `app/Models/User.php`:

```php
use Aegis\\Traits\HasSecurityTokens;

class User extends Authenticatable
{
    use HasSecurityTokens;
}
```

### Step 5: Add Security Log Channel (Optional)

Add to `config/logging.php`:

```php
'channels' => [
    'security' => [
        'driver' => 'single',
        'path' => storage_path('logs/security.log'),
        'level' => 'info',
    ],
],
```

### Done!

Your Laravel app is now protected. No additional code changes needed.

---

## For Package Developers

### Local Development Setup

```bash
git clone https://github.com/warrigodson/laravel-aegis.git
cd laravel-aegis
composer install
vendor/bin/phpunit
```

### Testing in Local Laravel App

Add to your Laravel app's `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../laravel-aegis"
    }
  ],
  "require": {
    "warrigodson/laravel-aegis": "@dev"
  }
}
```

Then:

```bash
composer update warrigodson/laravel-aegis
php artisan shield:install
```

---

## Verification

### Check Package Discovered

```bash
php artisan package:discover
```

Should show: `yourname/laravel-aegis ............................. DONE`

### Check Facade Available

```bash
php artisan tinker
>>> Aegis::sanitize('<script>test</script>')
=> ""
```

### Check Config Published

```bash
cat config/aegis.php
```

### Check Migrations Published

```bash
ls -la database/migrations/*security*
```

---

## Troubleshooting

### Facade Not Found

```bash
composer dump-autoload
php artisan config:clear
php artisan cache:clear
```

### Migrations Not Running

```bash
php artisan migrate:status
php artisan migrate
```

### Middleware Not Working

Check `.env`:
```env
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_AUTO_MIDDLEWARE=true
```

Clear cache:
```bash
php artisan config:clear
php artisan route:clear
```

---

## Uninstallation

### Step 1: Remove Package

```bash
composer remove warrigodson/laravel-aegis
```

### Step 2: Rollback Migrations (Optional)

```bash
php artisan migrate:rollback --step=2
```

### Step 3: Remove Published Files (Optional)

```bash
rm config/aegis.php
rm database/migrations/*create_security_events_table.php
rm database/migrations/*create_session_tokens_table.php
```

---

## Support

- **Documentation:** [docs/](docs/)
- **Issues:** https://github.com/warrigodson/laravel-aegis/issues
- **Security:** security@warrigodson.com

