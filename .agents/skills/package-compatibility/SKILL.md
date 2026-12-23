---
name: package-compatibility
description: "Use this skill when reviewing code, dependencies or CI in the Statamic Instagram addon against the supported PHP, Laravel and Statamic versions, or composer constraints."
---

# Package Compatibility

The supported range is the one in `composer.json`; judge code by it, not by the locally installed versions. v2 lives on the `2.x` branch with an older range, so do not port v3-only syntax or APIs there.

## Workflow

1. Read `composer.json` first for the PHP, Laravel and Statamic constraints.
2. Check changed code against Laravel and Statamic APIs that exist in the lowest version the constraint allows. Check Statamic's changelog before moving its floor; the commit that set it (`80f7a24`) does not record why.
3. CI is `.github/workflows/tests.yml`; read it for the PHP versions and gates. When you change a constraint, say why in the pull request.
4. Validate locally with `composer test`.

## Rules

- Raise the constraint before using an API newer than the lowest version it allows.
- Meta API versions and hosts are part of the code. Check Meta's changelog before bumping one, and say what you verified.
