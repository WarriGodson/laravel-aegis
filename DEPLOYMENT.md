# Laravel Aegis - Deployment Guide

## Prerequisites

1. GitHub repository created at: https://github.com/WarriGodson/laravel-aegis
2. Git initialized and committed locally
3. Packagist account ready

## Step 1: Push to GitHub

```bash
cd C:\MAMP\htdocs\projects\gitProjects\xss_security\packages\laravel-aegis
git push -u origin main
```

## Step 2: Create a Release on GitHub

1. Go to https://github.com/WarriGodson/laravel-aegis/releases
2. Click "Create a new release"
3. Tag version: `v1.0.0`
4. Release title: `Laravel Aegis v1.0.0 - Initial Release`
5. Description:

```markdown
# Laravel Aegis v1.0.0 🛡️

**Enterprise-grade security shield for Laravel applications**

## Features

✅ XSS Protection with automatic input sanitization  
✅ Security Headers (CSP, HSTS, X-Frame-Options, etc.)  
✅ Client Fingerprinting (JA3/JA4)  
✅ Rate Limiting & Throttling  
✅ Token Management with device tracking  
✅ IP Reputation & Blocking  
✅ Security Event Logging  
✅ Clean Facade API  
✅ Auto-configuration with full customization  

## Installation

```bash
composer require warrigodson/laravel-aegis
php artisan aegis:install
php artisan migrate
```

## Quick Start

```php
use Aegis\Facades\Aegis;

// Sanitize input
$clean = Aegis::sanitize($request->input('content'));

// Create secure tokens
$token = Aegis::createToken($user);

// Check IP reputation
if (Aegis::shouldBlockIp($request->ip())) {
    abort(403);
}
```

## Documentation

- [README](https://github.com/WarriGodson/laravel-aegis#readme)
- [Complete Usage Guide](https://github.com/WarriGodson/laravel-aegis/blob/main/USAGE.md)
- [Contributing](https://github.com/WarriGodson/laravel-aegis/blob/main/CONTRIBUTING.md)

## Requirements

- PHP 8.1+
- Laravel 10.x, 11.x, or 12.x

## What's New

This is the initial release of Laravel Aegis, providing comprehensive security features for Laravel applications.

---

**Full Changelog**: https://github.com/WarriGodson/laravel-aegis/commits/v1.0.0
```

6. Click "Publish release"

## Step 3: Submit to Packagist

1. Go to https://packagist.org/
2. Login or register
3. Click "Submit"
4. Enter repository URL: `https://github.com/WarriGodson/laravel-aegis`
5. Click "Check"
6. Packagist will validate your `composer.json`
7. Click "Submit"

## Step 4: Enable Auto-Updates (Optional)

### GitHub Webhook

1. Go to Packagist package page: https://packagist.org/packages/warrigodson/laravel-aegis
2. Click your username → "API Token"
3. Copy your API token
4. Go to GitHub repository settings
5. Navigate to "Webhooks" → "Add webhook"
6. Payload URL: `https://packagist.org/api/github?username=WarriGodson`
7. Content type: `application/json`
8. Secret: Your Packagist API token
9. Events: "Just the push event"
10. Click "Add webhook"

Now Packagist will automatically update when you push to GitHub!

## Step 5: Test Installation

In a fresh Laravel project:

```bash
composer require warrigodson/laravel-aegis
php artisan aegis:install
php artisan migrate
```

Test the facade:

```php
use Aegis\Facades\Aegis;

$result = Aegis::sanitize('<script>XSS</script>Hello World');
// Should output: "Hello World"
```

## Step 6: Promote Your Package

### Add to your GitHub README

Add badges:

```markdown
[![Latest Version](https://img.shields.io/packagist/v/warrigodson/laravel-aegis.svg)](https://packagist.org/packages/warrigodson/laravel-aegis)
[![Total Downloads](https://img.shields.io/packagist/dt/warrigodson/laravel-aegis.svg)](https://packagist.org/packages/warrigodson/laravel-aegis)
[![License](https://img.shields.io/packagist/l/warrigodson/laravel-aegis.svg)](LICENSE)
```

### Share on Social Media

- Laravel News: Submit to https://laravel-news.com/submit
- Reddit: r/laravel, r/PHP
- Twitter/X: Tag @laravelphp
- Dev.to: Write an article about the package

### Create a Demo

Create a demo repository showing Aegis in action.

## Version Management

### Creating New Releases

```bash
# Make changes
git add .
git commit -m "Description of changes"
git push origin main

# Tag the release
git tag v1.0.1
git push origin v1.0.1
```

Packagist will automatically detect the new tag!

## Checklist

- [x] Git repository initialized
- [x] Initial commit made
- [x] Branch renamed to main
- [x] Remote added
- [ ] Pushed to GitHub
- [ ] GitHub release created
- [ ] Submitted to Packagist
- [ ] Auto-update webhook configured
- [ ] Tested installation from Packagist
- [ ] Package promoted

## Support

If you encounter any issues:

1. Check GitHub Issues: https://github.com/WarriGodson/laravel-aegis/issues
2. Email: contact@warrigodson.com

---

**Ready to deploy!** 🚀

Execute this command to push:

```bash
git push -u origin main
```

Then follow steps 2-6 above.
