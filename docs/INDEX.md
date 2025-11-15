# 📚 Laravel Security Shield - Documentation Index

Welcome to **Laravel Security Shield**! This index will guide you to the right documentation based on what you need.

---

## 🚀 Getting Started

### First Time Here?
👉 **Start with:** [`QUICKSTART.md`](QUICKSTART.md) - Get up and running in 5 minutes

### Want Complete Documentation?
👉 **Read:** [`README.md`](README.md) - Comprehensive features, configuration, and usage guide

### Integrating into Your Laravel App?
👉 **Follow:** [`INTEGRATION.md`](INTEGRATION.md) - Step-by-step integration instructions

---

## 📖 Documentation Files

| File | Purpose | When to Use |
|------|---------|-------------|
| **QUICKSTART.md** | 5-minute quick start guide | You want to get started immediately |
| **README.md** | Complete package documentation | You want to understand all features |
| **INTEGRATION.md** | Detailed integration guide | You're adding this to an existing Laravel app |
| **EXAMPLES.php** | Real-world code examples | You want to see practical usage patterns |
| **SUMMARY.md** | Package architecture overview | You want to understand the package structure |
| **VERIFICATION.md** | Implementation verification checklist | You want to verify everything is complete |
| **CHANGELOG.md** | Version history | You want to see what's new |
| **composer.json** | Package dependencies | You need to understand requirements |

---

## 🎯 Find What You Need

### Installation & Setup

**I want to install the package**
- Quick method: [`QUICKSTART.md`](QUICKSTART.md) → Step 1-2
- Detailed method: [`INTEGRATION.md`](INTEGRATION.md) → Step 1-2

**I want to configure the package**
- Quick config: [`QUICKSTART.md`](QUICKSTART.md) → Step 3
- Full config reference: [`README.md`](README.md) → Configuration section
- All settings: [`config/aegis.php`](config/aegis.php)

**I want to run the installation script**
- PowerShell script: [`setup.ps1`](setup.ps1)
- Manual steps: [`INTEGRATION.md`](INTEGRATION.md)

---

### Features & Usage

**I want to understand what this package does**
- Feature overview: [`README.md`](README.md) → Features section
- How it works: [`README.md`](README.md) → How It Works section

**I want to see code examples**
- Basic usage: [`QUICKSTART.md`](QUICKSTART.md) → Step 5
- Advanced usage: [`EXAMPLES.php`](EXAMPLES.php) → All 10 examples
- Integration examples: [`INTEGRATION.md`](INTEGRATION.md) → Step 7

**I want to use specific features**

| Feature | Documentation |
|---------|--------------|
| **Input Sanitization** | [`README.md#input-sanitization`](README.md) |
| **IP Reputation** | [`README.md#ip-reputation`](README.md) + [`EXAMPLES.php`](EXAMPLES.php) Example 6 |
| **Behavior Throttling** | [`README.md#behavior-throttling`](README.md) + [`EXAMPLES.php`](EXAMPLES.php) Example 5 |
| **Security Headers** | [`README.md#security-headers`](README.md) + [`EXAMPLES.php`](EXAMPLES.php) Example 7 |
| **TLS Fingerprinting** | [`README.md#tls-fingerprinting-ja3ja4`](README.md) |
| **Token Management** | [`README.md#advanced-session-tokens`](README.md) + [`EXAMPLES.php`](EXAMPLES.php) Example 3 |
| **Events** | [`README.md#listening-to-events`](README.md) + [`EXAMPLES.php`](EXAMPLES.php) Example 4 |

---

### Configuration

**I want to understand all configuration options**
- Config file: [`config/aegis.php`](config/aegis.php)
- Environment variables: [`README.md`](README.md) → Environment Variables section
- Configuration guide: [`INTEGRATION.md`](INTEGRATION.md) → Step 4

**I want to customize specific features**
- Sanitization rules: [`config/aegis.php`](config/aegis.php) → `sanitize_input` section
- IP reputation: [`config/aegis.php`](config/aegis.php) → `ip_reputation` section
- Security headers: [`config/aegis.php`](config/aegis.php) → `headers` section
- Behavior weights: [`config/aegis.php`](config/aegis.php) → `suspicious_behavior` section

---

### Development

**I want to understand the package architecture**
- Architecture overview: [`SUMMARY.md`](SUMMARY.md) → Package Structure
- Service provider: [`src/AegisServiceProvider.php`](src/AegisServiceProvider.php)
- All components: [`VERIFICATION.md`](VERIFICATION.md) → All Components

**I want to run tests**
- Test instructions: [`VERIFICATION.md`](VERIFICATION.md) → Testing section
- Test files: [`tests/`](tests/)
- PHPUnit config: [`phpunit.xml`](phpunit.xml)

**I want to contribute or extend**
- Extending guide: [`README.md`](README.md) → Extending the Package section
- Custom scoring: [`EXAMPLES.php`](EXAMPLES.php) → Example 5
- Custom listeners: [`EXAMPLES.php`](EXAMPLES.php) → Example 4

---

### Troubleshooting

**I'm having installation issues**
- Common issues: [`INTEGRATION.md`](INTEGRATION.md) → Troubleshooting section
- Verification steps: [`INTEGRATION.md`](INTEGRATION.md) → Verifying Installation

**I want to verify everything is working**
- Verification checklist: [`VERIFICATION.md`](VERIFICATION.md)
- Test endpoint: [`QUICKSTART.md`](QUICKSTART.md) → Step 5

**I want to check compatibility**
- Requirements: [`README.md`](README.md) → Requirements section
- Dependencies: [`composer.json`](composer.json) → `require` section

---

## 🗂️ Package Structure

```
laravel-aegis/
├── 📄 Documentation (12 files)
│   ├── QUICKSTART.md          ← Start here!
│   ├── README.md              ← Complete guide
│   ├── INTEGRATION.md         ← Integration steps
│   ├── EXAMPLES.php           ← Code examples
│   ├── SUMMARY.md             ← Package overview
│   ├── VERIFICATION.md        ← Verification checklist
│   ├── INDEX.md               ← This file
│   ├── CHANGELOG.md           ← Version history
│   ├── LICENSE                ← MIT License
│   ├── .gitignore             ← Git ignore
│   ├── composer.json          ← Dependencies
│   └── phpunit.xml            ← Test config
│
├── ⚙️ Configuration (1 file)
│   └── config/aegis.php
│
├── 🗄️ Database (2 migrations)
│   └── database/migrations/
│
├── 💻 Source Code (14 files)
│   ├── src/AegisServiceProvider.php
│   ├── src/Console/          ← Install command
│   ├── src/Middleware/       ← 5 middleware classes
│   ├── src/Services/         ← 3 service classes
│   ├── src/Models/           ← 2 models
│   ├── src/Traits/           ← HasSecurityTokens
│   └── src/Events/           ← 2 event classes
│
└── 🧪 Tests (3 files)
    ├── tests/Unit/           ← Unit tests
    └── tests/Feature/        ← Feature tests
```

---

## 📞 Quick Reference

### Commands

```bash
# Install the package
php artisan shield:install

# Run tests
vendor/bin/phpunit

# Publish config
php artisan vendor:publish --provider="Aegis\\AegisServiceProvider" --tag=config

# Check routes
php artisan route:list
```

### Middleware Aliases

```php
'shield.sanitize'     // Input sanitization
'shield.headers'      // Security headers
'shield.ip'           // IP reputation
'shield.behavior'     // Behavior throttling
'shield.fingerprint'  // TLS fingerprinting
```

### Environment Variables

```env
SECURITY_SHIELD_ENABLED=true
SECURITY_SHIELD_SANITIZE=true
SECURITY_SHIELD_HEADERS=true
SECURITY_SHIELD_BEHAVIOR=true
SECURITY_SHIELD_IP_REPUTATION=false
SECURITY_SHIELD_TOKENS=false
```

---

## 🎓 Learning Path

### Beginner
1. Read [`QUICKSTART.md`](QUICKSTART.md)
2. Follow installation steps
3. Test with example endpoint
4. Review [`config/aegis.php`](config/aegis.php)

### Intermediate
1. Read [`README.md`](README.md) completely
2. Review [`EXAMPLES.php`](EXAMPLES.php)
3. Implement custom event listeners
4. Configure IP reputation

### Advanced
1. Study [`SUMMARY.md`](SUMMARY.md)
2. Extend middleware classes
3. Implement custom behavior scoring
4. Build security dashboard

---

## 📧 Support

- **Questions?** Check [`README.md`](README.md) → Support section
- **Issues?** Check [`INTEGRATION.md`](INTEGRATION.md) → Troubleshooting
- **Examples?** Check [`EXAMPLES.php`](EXAMPLES.php)

---

**Happy Securing! 🛡️**

