# Kanka Agent Guide

## Runtime and Setup

- This is a PHP 8.5+ Laravel 13 application using Pest 4, Vue, Vite, and Yarn.
- Local development runs in Laravel Sail. Start services with `vendor/bin/sail up -d`; run PHP, Composer, Artisan, and Node commands through `vendor/bin/sail`.
- The Sail stack includes MariaDB, Redis, MinIO, Thumbor, Mailpit, and Meilisearch. See `docs/running.md` for the initial dependency-install command and environment setup.
- Initial setup order is: configure `.env`, start Sail, create public MinIO buckets named `kanka` and `thumbnails`, run `vendor/bin/sail artisan kanka:install`, then run `vendor/bin/sail artisan setup:meilisearch`.

## Commands

- Run focused tests with `vendor/bin/sail artisan test --compact <test-path>` or `vendor/bin/sail artisan test --compact --filter=<test-name>`.
- Feature tests use in-memory SQLite, `RefreshDatabase`, a null Scout driver, and no logs database. Campaign tests commonly need the helpers `->asUser()->withCampaign()` from `tests/TestCase.php`.
- Format changed PHP files with `vendor/bin/sail bin pint --dirty --format agent`.
- Run PHPStan with `vendor/bin/sail composer run test:types`.
- Run the frontend dev server with `vendor/bin/sail yarn dev`; build production assets with `vendor/bin/sail yarn build`. The build removes replaced files under `public/build/`, so commit intentional generated asset changes.

## Application Boundaries

- Application wiring is split across `bootstrap/app.php`, `app/Http/Kernel.php`, and `app/Providers/RouteServiceProvider.php`; preserve this structure when adding middleware, providers, or routes.
- Campaign UI routes live in `routes/campaigns/*.php` under `/w/{campaign}`. The route binding uses `Campaign::acl()`, so preserve ACL-scoped campaign resolution.
- API v1 routes are under `/api/1.0`, use Passport authentication and rate limiting, and public API routes are separate under `/api/public`.
- Model observers are registered directly on models via `#[ObservedBy]` and run across web requests, console commands, queues, and tests. Use `saveQuietly()` in bulk console/queue jobs when you intentionally want to bypass observer side effects.
- Production uses MariaDB while tests use SQLite. Preserve existing driver-specific migration handling and do not assume SQLite exercises MariaDB SQL or foreign-key behavior.

## Conventions

- Use `__()` for user-facing text; translations are maintained separately from English development. Never hardcode english like __('Close') but always use __('crud.actions.close') instead.
- Before adding a new translation key, search lang/en/ by English value (e.g. rg -i "'Close'" lang/en/) and check lang/en/crud.php for common UI actions/labels (crud.actions.*, crud.fields.*, etc.).
- Only add a new key when no semantically matching key exists in crud.php or the feature's own lang file.
- Prefer existing route, controller, model, factory, and test patterns before introducing new structure.
- Prefer writing tailwind classes instead of custom css.
- Re-use existing Kanka UI conventions (bg-base-100 for section backgrounds, no borders between headers/body/footer of elements, no background on footers, always use the <dialog> element styling for modals).
- Prefer method changing on PHP services using CampaignAware, UserAware, RequestAware traits and then calling $service->campaign($campaign)->user($user).
- Prefer simple solutions to problems that are easy to review and don't touch large parts of the application, unless requested.
- Avoid n+1 queries at all costs.

## Nomenclature

The code and models use old names, while the interface in english uses updated terms. Always use the updated terms for user-facing text.
- campaign -> world
- entity -> entry
- post -> article
- attribute -> property