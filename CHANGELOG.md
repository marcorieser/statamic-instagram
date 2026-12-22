# Changelog

## [Unreleased]

### Added
- Pest test suite (`Http::fake()`) and GitHub Actions workflow running Pint and Pest on PHP 8.5 and 8.6 with Laravel 13.
- PHPStan (Larastan) at level max, Rector and a Pint config, run in CI and through the `analyse`, `lint` and `refactor` Composer scripts.

### Changed
- Minimum requirements are now PHP 8.5, Laravel 13 and Statamic 6.
- Unified login is now the default login method. Set `INSTAGRAM_LOGIN_METHOD=instagram` to keep using an Instagram login token.
- The feed is fetched and cached once per account (up to `max_items`) and the tag's `limit` is applied in memory, so every limit shares one API call.
- Child media of albums are fetched together with the feed, without extra requests, and `include_child_posts` is gone.
- The cache holds plain arrays only, so Laravel 13's `serializable_classes` needs no allow-list. If a refetch fails, the last good copy is served for up to `cache.stale_ttl`.
- Requests to Meta time out after 10 seconds and are retried once on a connection or server error.
- A failing tag reports the exception and renders nothing, and rethrows in debug mode.
- `Media` and `Profile` are readonly and no longer write to the cache.

### Breaking
- The config is restructured: `accounts` is keyed by handle, `login_method` is now `login`, `cache.key_prefix` and `cache.duration` are now `cache.prefix` and `cache.ttl`, and there are new `max_items` and `cache.stale_ttl` keys. Republish the config.
- `InstagramAPI` is replaced by the stateless `Instagram` class (`profile()`, `feed()`, `media()`, `refreshToken()`), which takes the handle per call. `setLimit()` and `setHandle()` are gone.
