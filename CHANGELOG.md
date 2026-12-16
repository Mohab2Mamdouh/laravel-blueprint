# Changelog

All notable changes to `blueprint-php/laravel` are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- `blueprint.pagination.max_per_page` (default 100, `null` disables): repository pagination caps a
  client `?per_page=`; a missing, non-integer or non-positive value falls back to the caller's
  `perPage`. Applies to `query()` (`PAGINATE`, `CURSOR_PAGINATE`), `paginate()` and
  `paginateWithQuery()`.
- `Localize` negotiates the full `Accept-Language` header: quality order, then the primary subtag
  (`en-GB` → `en`). An unsupported user `language` now falls through to the header.
- `composer lint` / `composer format` (Laravel Pint); CI runs `pint --test`.

### Fixed
- `HasUuid`, `HasStatus` and `HasMeta` threw `LogicException` ("must return a relationship
  instance") on any model that did not declare their optional config property: `$this->x ?? …`
  went through Eloquent's magic `__isset` and called the same-named method as a relation. All
  traits (`HasSlug`, `Filterable` too) now read the property only when declared.
- `HasUuid`: `$model->uuid` recursed forever with the default column; it now returns the raw value
  (or the custom column's).
- `Repository::restore()` used `id` and crashed on a missing row; it now uses the model key and
  throws `ModelNotFoundException`. `touch()`, `getByIds()`, `paginate()` and
  `paginateWithQuery()` use the model key instead of a hard-coded `id`.
- `Filterable`: an array `q`, `sort_by` or `sort_dir` (e.g. `?q[]=x`) is ignored instead of a 500.
- `LogHelper`: `logging.max_trace_length => null` kept nothing (cast to 0); it now keeps the full
  trace, as documented.
- Tracked seed commands with `--tenant` listed tenants from the bare `tenancy.tenant_model`
  query, bypassing an app's own `Tenancy::query()` (e.g. one that excludes tenants whose database
  is not on this machine), so one unreachable tenant broke the run. They now go through
  `tenancy()->query()`, as stancl's `tenants:*` commands do.
- `byKeywords` quotes columns with the connection's grammar instead of MySQL-only backticks.

### Removed
- The `foreignId` and `uuid` Blueprint macros: Blueprint's real methods of the same names always
  took precedence, so the macros never ran.

## [3.1.0] - 2026-11-20

### Added
- `Repository::applyScopes(Builder $query, array $scopes)` (also on `RepositoryInterface`): applies a
  scopes array to any builder of the repository's model — a relation's or a `whereHas` subquery's
  included — so a listing and its constrained eager load run the same filters.

### Changed
- `query()` now runs scopes through `applyScopes()`: in the model's declared order when it uses
  `AcceptedScopes` (`orderScopes()` was previously never called), and only a LIST-shaped parameter
  is spread as varargs. A string-keyed array is passed as one argument, so a request such as
  `?scopes[byFrom][x]=1` can no longer become a named argument and fail with a 500.
- `PAGINATE` and `CURSOR_PAGINATE` append the primary key as a tiebreaker when sorting by another
  column, so rows no longer repeat or go missing across pages on ties.

### Note
- Builder macros (e.g. SoftDeletes' `onlyTrashed`) remain callable by design: whitelist request
  scopes against the model's `acceptedScopes()` before passing them in.

## [3.0.0] - 2026-11-14

### Changed
- Requires PHP 8.5.12 or newer.
- Supports Laravel 13 as well as Laravel 12 (Testbench 11 / PHPUnit 12 for the test suite).

## [2.0.0] - 2026-11-14

First public release as `blueprint-php/laravel` (previously the private `mohab/laravel-blueprint`).
The 1.x tags are the legacy `Mohab\LaravelBlueprint` code — don't install them.

### Added
- Platform split: `PlatformService`, `PlatformRequest`, `PlatformResource`, `HasPlatform`,
  `Platform` and `Version` enums, and `PlatformBindingServiceProvider`.
- Generators: `make:platform-service`, `make:platform-request`, `make:platform-resource`,
  `make:repo` and `make:action`.
- Tracked seeders: `seed`, `seed:rollback`, `seed:reset` and `seed:status`, with optional
  per-tenant runs on `stancl/tenancy`.
- Middleware: `Localize`, `RequestContext`, `SetDefaultPlatform` and `ValidatePlatformVersion`.
- Request-context logging (`TapRequestContext`, `RequestContextProcessor`), and `dbg()` with
  `DebugException`.
- `AcceptedScopes`, `HasFilterableScopes`, `Sortable`, `ScopeableRegistry` and the
  `UniqueTranslatable` rule.
- `ProvidesSettings` contract and the `blueprint.settings.repository` config key for `getSettings()`.
- `blueprint.seeders.default_target` config key.
- Publishable stubs (`blueprint-stubs`); published copies override the package's own.
- Publishable tracked-seeders migration (`blueprint-migrations`).
- Test suite and CI.

### Changed
- Namespace `Mohab\LaravelBlueprint` → `BlueprintPhp\Laravel`.
- Requires Laravel 12.
- Migrations are published instead of loaded automatically.
- `Actor` and `BelongsToUser` resolve the user model from `auth.providers.users.model`.

### Removed
- The built-in Settings module (model, repository, service, request). Bring your own and point
  `blueprint.settings.repository` at it.
- `FcmHelper`, `UploadImages` and the `generate:seed` command.
