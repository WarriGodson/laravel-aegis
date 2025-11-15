# Changelog

All notable changes to `laravel-aegis` will be documented in this file.

## [Unreleased]

### Added
- Initial release of Laravel Security Shield
- Input sanitization middleware with XSS protection
- IP reputation scoring via AbuseIPDB integration
- Behavior-based throttling with Redis support
- Automatic security headers injection (HSTS, CSP, X-Frame-Options, etc.)
- JA3/JA4 TLS fingerprint logging
- Advanced session token management with `HasSecurityTokens` trait
- Auto-discovery and auto-middleware injection
- Comprehensive configuration with environment variable support
- Event system (`IpBlocked`, `SuspiciousBehaviorDetected`)
- Security events logging to dedicated channel
- Database migrations for `security_events` and `session_tokens`
- PHPUnit test suite with unit and feature tests
- Comprehensive documentation and integration guide

### Security
- Safe defaults: sanitization, headers, and behavior throttling enabled out of the box
- IP reputation and advanced tokens disabled by default (opt-in features)
- CSRF-aware sanitization (works alongside Laravel's CSRF protection)
- Defense-in-depth security philosophy

## [1.0.0] - 2025-01-15 (Planned)

### Initial Production Release
- Stable API
- Full Laravel 10 & 11 support
- Production-tested in real-world applications

