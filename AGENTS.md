# Statamic Instagram

Statamic addon (a Laravel package) that fetches Instagram posts and profile data through Meta's Instagram Platform API and exposes them as Antlers tags and a PHP API.

## Package Conventions

- Use Laravel- and Statamic-native APIs and the existing service provider shape. Add no abstraction, file or dependency unless Laravel and Statamic lack what is needed.
- Prefer early returns to `else` branches. A `foreach` that only builds or filters an array is a collection call (`map()`, `filter()`, `first()`, `mapWithKeys()`); a loop that acts on each item is fine.
- Put each call of a method chain on its own line once the statement is longer than 100 characters. Pint never splits a chain, so this is for you to do.
- Narrow untyped data where it comes in: Meta's JSON and config values are `mixed`. Read them through `ApiData` and throw on a shape that is wrong, instead of casting or dropping it.
- Values from `env()` are strings. Read numeric config such as `limit`, `max_items` or `cache.ttl` loosely through `ApiData` (a `"5"` must work) and throw when it is not a number.
- Cache only plain arrays, through `Cache\Store`, so nothing depends on Laravel 13's `cache.serializable_classes = false` (issue #8). Models are built from the cached arrays and are never cached themselves.

## Domain Notes

- Two login methods. `unified` is the default: a system user token against `graph.facebook.com`. `instagram` is Instagram login against `graph.instagram.com`, with a 60-day token the addon refreshes. Meta's docs say a Unified token's expiry depends on its configuration (the README tells users to pick `Never`); the addon never refreshes it.
- A token refresh returns a different token string than the one sent, but the original token keeps working as long as it is refreshed in time (observed, not documented by Meta). Keep the configured token and ignore the returned string.
- Check Meta's behaviour in its docs before relying on it, and say when something is unverified.

## Quality Bar

- PHPStan (Larastan) runs at `level: max` over `src`. Fix the underlying type instead of using `assert()` or casts. Use no baseline and no `ignoreErrors`. Suppress an error inline only when it cannot be fixed, as `@phpstan-ignore <identifier> -- <reason>`, on the line it concerns. A type Statamic leaves out goes in the PHPStan stub `.phpstan/stubs/statamic.stub`, only when the code uses the value.
- `declare(strict_types=1)` in every PHP file. Pint (`pint.json`) and Rector (`rector.php`) are gates; run `composer lint` and `composer refactor` instead of formatting by hand.
- Aim for 100% type coverage, code coverage and mutation score: write every new test as if that bar applied. The `package-testing` skill has the rules.

## Git & Commits

- Commit only when explicitly instructed for that specific commit.
- Write commit messages and pull request descriptions without co-author trailers or AI attribution.
- Work on a branch and open a pull request for every change, new features included.
- Open every pull request as a draft (`gh pr create --draft`). The maintainer marks it ready and merges it; do not do that yourself.
- Stack a pull request that builds on an unmerged one on its branch (`--base <branch>`), so the stack can be merged in order or one by one.
- Commit in logical units: one self-contained change per commit; split unrelated changes.
- Keep subjects short, imperative and precise (e.g. `Add Pest test suite`); add a body only when the subject is not self-explanatory.
- Title a pull request with a short release-note line and, where the labels exist, give it one release label (`breaking`, `enhancement`, `bug`, `documentation`, `dependencies` or `maintenance`).
- Keep the description to what changes and why. List breaking changes as short bullets under a `**Breaking:**` line.

## Layout

- `ApiData` (`src/ApiData.php`) is the entry point for typed reads from Meta's JSON and config arrays. `Graph\Client` is the only class that calls Meta; `Cache\Store` is the only class that caches; `Instagram` is the stateless PHP API.
- `.phpstan/stubs/statamic.stub` holds the types PHPStan needs that Statamic leaves out.
- `.agents/skills/` holds local skills for agents. They are development material and are not shipped.

## Releases

- Name tags and GitHub releases `vX.Y.Z` (SemVer). `main` becomes v3 when the v3 stack is merged; v2 fixes go to the `2.x` branch.
- Record user-visible changes under `## [Unreleased]` in `CHANGELOG.md`.
- Get explicit approval before you tag, push a tag, publish a release or create labels.

## Quick Commands

- `composer test` is the full gate. Fix style with `composer lint` and `composer refactor`. The other scripts and how to run one test are in the `package-testing` skill.
