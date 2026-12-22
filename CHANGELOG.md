# Changelog

## [Unreleased]

### Added
- Pest test suite (`Http::fake()`) and GitHub Actions workflow running Pint and Pest on PHP 8.5 and 8.6 with Laravel 13.
- PHPStan (Larastan) at level max, Rector and a Pint config, run in CI and through the `analyse`, `lint` and `refactor` Composer scripts.

### Changed
- Minimum requirements are now PHP 8.5, Laravel 13 and Statamic 6.
- Unified login is now the default `login_method`. Set `INSTAGRAM_LOGIN_METHOD=instagram` to keep using an Instagram login token.
