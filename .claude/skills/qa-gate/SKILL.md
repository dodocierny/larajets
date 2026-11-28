---
name: qa-gate
description: Running the project QA gate correctly and diagnosing its failures. Use before reporting any code change as done, when the gate fails strangely or hangs, and after any in-container composer operation.
---

# QA gate discipline

The gate is `make project-code-review` (composer lint → Rector →
PHP-CS-Fixer → PHPStan level 9 → PHPUnit → advisory PHPCS). It must
pass after **every** code change, before reporting work as done, run
against the whole project (it takes no path argument).

## What "green" means

- PHPUnit must print plain `OK (N tests, N assertions)`.
  `OK, but there were issues!` = **not done**, even though the step
  summary says PASS. Inspect with
  `docker compose exec app vendor/bin/phpunit --display-all-issues --no-progress`.
- Typical notice source: expectation-less `createMock()` → use
  `self::createStub()`.
- PHPCS is advisory (140 characters). A warning is yours: wrap the
  line you introduced.
- PHP-CS-Fixer prints "currently supports PHP syntax only up to PHP
  8.5" on every run. That is expected (see CLAUDE.md) and is not a
  failure; the result line is `Found 0 of N files that can be fixed`.

## How to run it

- **Foreground, one at a time.** Never start a second run while one is
  going and never run PHPUnit beside the user's gate: every process
  shares the one test database.
- **Always the Make targets, never `vendor/bin/*` directly** for the
  gate itself: `make project-phpstan` passes `--memory-limit 1024M`,
  `make project-tests` clears the config cache first.
- If the whole gate is too slow for one call, run its steps:
  `make project-lint`, `make project-rector-check`,
  `make project-csfixer-check`, `make project-phpstan`,
  `make project-tests`, `make project-phpcs`.
- Fixing style or Rector findings: `make project-rector-fix`, then
  `make project-csfixer-fix`, then the gate again. Rector first, because
  the fixer tidies what Rector writes.

## What PHP 8.6 takes away for now

- No Xdebug: no coverage run and no step debugging.
- No ParaTest: the suite runs in one process. Do not add `--parallel`.

Both come back when the tools release PHP 8.6 support; until then do
not try to work around them with platform overrides.

## Stale vendor cache

macOS Docker Desktop's bind mount can serve the container **stale
directory listings** for `vendor/`. An in-container
`composer require/update/dump-autoload` then rebuilds the classmap
through the broken listing and silently drops classes; a Rector or
PHP-CS-Fixer run right after can rewrite many files wrongly.

- After an in-container composer operation, check the toolchain before
  any fixer: `make project-csfixer-check` on the untouched tree must
  propose zero changes.
- Symptoms: PHPStan `attribute.notFound` or `class.notFound` for vendor
  classes that exist; diagnostic: `find vendor -type f | wc -l` on the
  host against the container. A mismatch means a stale listing.
- Recovery is the user's: `make init`, then
  `vendor/bin/phpstan clear-result-cache`.

## Reporting

Report the gate's actual result. If a step failed, say which and why;
never claim done past a red or yellow gate. Failures caused by the
change get fixed before "done"; anything else is stated plainly.
