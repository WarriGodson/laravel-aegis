# Contributing to Laravel Security Shield

Thank you for considering contributing to Laravel Security Shield! This document outlines the contribution process.

## Code of Conduct

Be respectful, professional, and constructive in all interactions.

## How to Contribute

### Reporting Bugs

1. Check if the issue already exists
2. Use the GitHub issue tracker
3. Include:
   - Laravel version
   - PHP version
   - Package version
   - Steps to reproduce
   - Expected vs actual behavior

### Security Vulnerabilities

**DO NOT** open a public issue for security vulnerabilities.

Email: **security@warrigodson.com**

### Suggesting Features

1. Open a GitHub issue
2. Describe the feature and use case
3. Explain why it would benefit the community

### Pull Requests

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Make your changes
4. Add tests for new features
5. Ensure all tests pass: `vendor/bin/phpunit`
6. Follow PSR-12 coding standards
7. Commit with clear messages
8. Push and create a pull request

## Development Setup

```bash
git clone https://github.com/warrigodson/laravel-aegis.git
cd laravel-aegis
composer install
vendor/bin/phpunit
```

## Testing

All new features must include tests:

```bash
vendor/bin/phpunit
vendor/bin/phpunit --filter TestName
```

## Coding Standards

- Follow PSR-12
- Use strict types: `declare(strict_types=1);`
- Add PHPDoc blocks for all methods
- Keep methods focused and small
- Use descriptive variable names

## Documentation

Update documentation for:
- New features
- API changes
- Configuration options
- Breaking changes

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

