---
name: package-testing
description: "Use this skill when writing, editing, fixing or reviewing tests in the Statamic Instagram addon, or when running its quality gates (Pest, PHPStan, Pint, Rector)."
---

# Package Testing

## Workflow

1. Write the smallest failing test for the behaviour first, then the smallest change that makes it pass.
2. Cover the happy path, the failure path (a non-2xx response, a missing field) and invalid input where it is possible, such as config values that arrive as strings (`'5'`, `'false'`).
3. While working, run only what you changed: `vendor/bin/pest --filter "<name>"`. `composer test:unit` always runs in parallel, which is slower for a single test.
4. At the end, run the full `composer test` once.

## Scripts

| Script | Runs |
|---|---|
| `composer test` | the full gate: analyse, lint:check, refactor:check, test:unit |
| `composer test:unit` | `pest --parallel` |
| `composer analyse` | PHPStan (Larastan) over `src` and `tests` |
| `composer serve` | the Testbench workbench site; pass the token as `INSTAGRAM_ACCESS_TOKEN=... composer serve` |
| `composer lint` / `composer refactor` | apply Pint / Rector fixes (the `:check` variants only report) |

There are no coverage or mutation scripts yet. Write tests so that 100% type coverage, code coverage and mutation score is reachable.

## Test layout

- `tests/Unit` holds tests that need neither HTTP nor the cache; `tests/Feature` holds tests that use `Http::fake()` and the cache. `tests/Pest.php` binds `tests/TestCase.php` to both.
- `tests/ArchTest.php` and `tests/PackageConventionsTest.php` check the package as a whole: architecture rules, the README documenting every tag and config key, PHPStan suppressed only inline with an identifier and a reason, and a `covers()` declaration in every test file.
- `tests/TestCase.php` extends Statamic's `AddonTestCase` and sets the array cache with `serialize` on and `cache.serializable_classes = false`, like Laravel 13. Keep that: it is the regression test for issue #8, together with the test that the cache holds only arrays.
- Fake the API with `Http::fake([...])` and assert requests with `Http::assertSent()` and `assertSentCount()`. Never call Meta.
- Set config per test with `config([...])`.
- Test observable behaviour: what a tag or the API returns, which requests are sent, what is cached.
- Declare what a test checks with `covers(<Class>::class, ...)` right after the imports, including classes it checks through another one, and mark a test that checks no class `->coversNothing()`. Do not use `mutates()`. `covers()` makes PHPUnit credit a test's coverage only to the classes it names, so a mutant runs only its own class's tests and is killed by an assertion, not by Pest's timeout.
- Use datasets for repeated cases.

## Tooling

- Write Pest files without a namespace; Rector does not import names in `tests/`.
- Compute values in a method instead of class constants or property defaults; mutation testing does not cover code that runs at class load.
- Treat a surviving mutant as a prompt to simplify or test.
- Do not suppress a gate: no `@pest-mutate-ignore` and no PHPStan baseline. A PHPStan error that cannot be fixed gets `@phpstan-ignore <identifier> -- <reason>` on its line.
