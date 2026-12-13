# Scan & Upgrade Report — laravel-blueprint (2026-12-13)

## Summary
Found and fixed a severe latent bug: `HasUuid`, `HasStatus` and `HasMeta` threw `LogicException` on
every model that did not declare their optional config property (i.e. with defaults), and
`HasUuid`'s accessor recursed forever. Also fixed a null-unsafe `restore()`, hard-coded `id` keys,
an unbounded client `?per_page=`, 500s on array filter input, a broken `max_trace_length => null`,
and a MySQL-only `byKeywords`. Added Accept-Language negotiation, a per-page cap and Pint linting.
Tests: 28 → 50, all passing; Pint clean.

## Stack detected
- Laravel package `blueprint-php/laravel` v3.1.0, PHP `^8.5.12`, Laravel `^12|^13`,
  spatie/laravel-translatable `^6`.
- Dev: Orchestra Testbench 10/11, PHPUnit 11.5/12; GitHub Actions matrix (L12/L13 × lowest/stable).
- No host PHP: everything ran in `php:8.5-cli` / `composer:2` docker images.
- No project CLAUDE.md; `composer.lock` is gitignored (library).

## Pre-existing state
- `git status --porcelain`: clean (no user changes). HEAD `47207e5` (v3.1.0).
- Tests before: **28 tests, 50 assertions, all pass**.
- Local vendor had 40 `composer audit` advisories (7 packages: laravel/framework, guzzle, symfony/*),
  all in the gitignored dev vendor tree, fixed by `composer update` within existing constraints.

## Changes applied
| Area | Change | Why | Files |
|------|--------|-----|-------|
| Bug (critical) | Config properties read via `property_exists($this, 'x') ? $this->x : default` | `$this->x ?? d` goes through Eloquent `__isset` → `getAttribute` → treats same-named method (`uuidColumn()`, `statusColumn()`, `metaColumn()`, …) as a relation → `LogicException`. Traits were unusable with defaults | src/Traits/HasUuid.php, HasStatus.php, HasMeta.php, HasSlug.php, Filterable.php |
| Bug | `getUuidAttribute(?string $value)` returns raw value for default column, else custom column | Infinite recursion on `$model->uuid` | src/Traits/HasUuid.php |
| Bug | `restore()` uses `whereKey()` + `firstOrFail()` | Crashed with "call on null" (500) for missing/non-trashed id; ignored custom PK | src/Repository/Eloquent/Repository.php |
| Bug | `touch()`, `getByIds()`, `paginate()`, `paginateWithQuery()` use model key | Hard-coded `id` broke custom primary keys | src/Repository/Eloquent/Repository.php |
| Security | Client `per_page` validated (positive int) and capped by `blueprint.pagination.max_per_page` (100, null = off) | `?per_page=1000000` could load a whole table (DoS); garbage values passed through | src/Repository/Eloquent/Repository.php, config/blueprint.php |
| Robustness | `Filterable` ignores non-scalar `q`, `sort_by`, `sort_dir` | `?q[]=x` → TypeError 500 | src/Traits/Filterable.php |
| Bug | `max_trace_length => null` keeps full trace | `(int) null` = 0 truncated everything, contrary to config docs | src/Helpers/LogHelper.php |
| Portability | `byKeywords` wraps columns with the connection grammar | Backticks are MySQL-only (fails on Postgres) | src/BlueprintServiceProvider.php |
| Dead code | Removed `foreignId` and `uuid` Blueprint macros | Real Blueprint methods always win; macros never ran (README never listed them) | src/BlueprintServiceProvider.php |
| DX | Added `laravel/pint` dev dep, `composer lint` / `composer format`, CI `pint --test` step | No lint tooling | composer.json, .github/workflows/tests.yml |
| Docs | README (pagination cap, Localize, lint commands), CHANGELOG `[Unreleased]` | Keep docs accurate | README.md, CHANGELOG.md |
| Tests | 22 new tests (4 files) covering every fix/feature; verified they fail on HEAD `src` (13 fail) | Critical logic had no coverage | tests/HasUuidTest.php, tests/ModelTraitsTest.php, tests/RepositoryTest.php, tests/LocalizeAndLoggingTest.php |
| Deps | `composer update` of the local (gitignored) vendor: laravel/framework 13.42 → 13.46, testbench 11.3 → 11.4, phpunit 12.5.44 → 12.5.48 | Audit: 40 advisories → 0 | vendor/ (untracked) |

## Features added
1. **Accept-Language negotiation** in `Localize`: honours q-values and primary subtags
   (`fr;q=0.9,ar-EG;q=0.8` → `ar`, `en-GB` → `en`, `pt-BR` exact). Before, only an exact bare header
   like `ar` matched; real browser headers always fell back. An unsupported user `language` now
   falls through to the header instead of straight to `app.locale`.
2. **`blueprint.pagination.max_per_page`**: configurable cap on client page size (see above).
3. **Lint tooling**: `composer lint` / `composer format` + CI step.

## Verification
```
docker run --rm --user $(id -u):$(id -g) -v "$PWD":/app -w /app php:8.5-cli vendor/bin/phpunit
  → before: OK (28 tests, 50 assertions); after: OK (50 tests, 84 assertions)
docker run ... php:8.5-cli vendor/bin/pint --test                      → PASS 75 files
docker run ... composer:2 composer audit                               → No advisories (was 40)
New tests against HEAD src (git archive HEAD src config, mounted over /app/src):
  → 8 errors + 5 failures, i.e. the tests catch every fixed bug
Laravel 12 compatibility (scratch copy, composer require laravel/framework:12.*, v12.77.0)
  → OK (50 tests, 84 assertions)
python3 -c "import json; json.load(open('composer.json'))"            → ok
```

## Recommended but NOT applied
| Priority | Item | Reason / risk |
|----------|------|---------------|
| High | Tag a release (3.1.1 or 3.2.0) soon | The trait crash affects every consumer using `HasUuid`/`HasStatus`/`HasMeta` with defaults |
| High | Raise `laravel/framework` floor to a patched version (e.g. `^12.x.y\|^13.46`) | Several framework advisories (one high). Library-policy decision; consumers' own lock files control this today |
| Med | `Filterable` with empty `$sortable` allows sorting by any column (incl. `password`) | Documented behaviour; switching to deny-by-default is a breaking change |
| Med | Escape `%`/`_` in `Filterable::applySearch` and `search`/`byKeywords` macros | Needs an `ESCAPE` clause that differs per driver (SQLite has no default escape) |
| Med | `BelongsToUser` global scope + `abort(403)` in `deleting` | Model-layer HTTP aborts surprise in jobs/console; design choice |
| Med | `RequestContext` trusts `X-Request-Id` verbatim | Validate/limit length to avoid log injection; behaviour change for clients |
| Low | `CacheHelper::forgetModelClass()` never clears `rememberForModel()` entries (they are not tagged) | Needs a tagging redesign; docs overstate it |
| Low | Unused config keys `cache.enabled`, `cache.remember_forever`, `cache.ttl` | Removing churns published configs; document or wire them |
| Low | `HasMeta::hasMeta()` is literal-key while `getMeta()` uses dot notation | Changing either alters behaviour |
| Low | `Repository::getByUuid()` hard-codes `uuid` column | `uuidColumn()` is protected; would need a public hook |
| Low | PHPUnit 13 major available | Not needed; 12.x is supported |
| Low | `Responser::fail` hard-codes a 10000-char trace limit instead of `logging.max_trace_length` | Small, but changes existing log output |

## Notes for the owner
- Nothing committed. All changes are in the working tree; 4 new untracked test files plus this report.
- Behaviour changes worth a CHANGELOG read: `restore()` now throws `ModelNotFoundException` (404)
  instead of an Error; client `per_page` above 100 is capped (set `max_per_page => null` to keep the
  old behaviour); `Localize` lets an unsupported user language fall through to the header.
- `HasUuid::getUuidAttribute()` return type widened from `string` to `?string`.
- Composer ran with `--ignore-platform-req=php` only because the `composer:2` image ships an older PHP;
  tests themselves ran on PHP 8.5.12.
