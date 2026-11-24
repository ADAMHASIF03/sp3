# E-Soal Selidik

Laravel 13 + Livewire 4 lecturer evaluation system for UIS.
Apache / PHP-FPM / MariaDB. Pest for tests.

## Versions
Majors are pinned on purpose; patches float. Local (Herd), CI and Docker must
use the same major. To change one, edit every place listed, on a branch, and
let CI pass before merging.

| What       | Version | Where it is set |
|------------|---------|-----------------|
| PHP        | 8.4     | Herd · `composer.json` (`require.php`, `config.platform.php`) · `docker/Dockerfile` `PHP_VERSION` · `tests.yml` + `lint.yml` + `audit.yml` `php-version` |
| Node       | 26 LTS  | Herd · `docker/Dockerfile` `NODE_VERSION` · `tests.yml` + `audit.yml` `node-version` |
| MariaDB    | 11.4    | `docker-compose.yml` · `tests.yml` service image |
| Redis      | 7       | `docker-compose.yml` · `tests.yml` service image |
| Laravel    | 13      | `composer.json` (`^13.0`) — bug fixes to Q3 2027, security fixes to Q1 2028 |
| Puppeteer  | exact   | `package.json` version + matching `allowScripts` entry |

- PHP packages: `composer.json` is the allowed range, `composer.lock` the exact
  tested versions. `composer update` (local) rewrites the lock; everywhere else
  runs `composer install` / `npm ci` from the lock. Always commit a lock file
  together with its manifest.
- After hand-editing `composer.json` without upgrading: `composer update --lock`.
- Never `npm audit fix --force` (it ignores package.json ranges).
- Dependabot (`.github/dependabot.yml`) opens weekly PRs; `audit.yml` fails on known
  vulnerabilities. MariaDB, Redis, PHP, Node and Laravel majors are never bot PRs:
  upgrade those by hand, one at a time, as this table says.
- Upgrading Puppeteer locally: bump the version and its `allowScripts` entry,
  then `npx puppeteer browsers install chrome-headless-shell`. Production uses
  the distro Chromium instead (`PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium`).

## UI stack
- Flux **free tier only**. No Flux Pro components (tabs, date picker,
  searchable select/combobox, autocomplete, file upload, charts, accordion).
- Admin + lecturer tables: PowerGrid with its Flux theme, for big lists
  (students, lecturers, courses, reports).
- Small settings lists (a handful of rows, mostly actions, e.g. academic
  sessions): plain `flux:table` inside `.table-brand`, with a per-row
  `flux:dropdown` Actions menu. Filters are whitelisted like any other input.
- Student tables, notifications (`Flux::toast()`), buttons, inputs, modals: Flux.
- Brand colour reaches Flux through `--color-accent*` in `resources/css/app.css`.
- Notifications: Flux toasts only. `Flux::toast()`; before a full redirect use
  `App\Support\Toast::next()` (shown on the next page). livewire-toaster is removed.
- Preline is removed: no hs-* markup or HSStaticMethods. Alpine (bundled with Livewire)
  covers small interactions. Skydash classes are removed too:
  use Flux components, Tailwind utilities and the brand-* colours.

## Roles
Admin, Lecturer, Student, KJ.
KJ is a relationship (`departments.head_lecturer_id`), not a role column.
`student_lecturer_assignments` is the authoritative student↔lecturer pairing.
Any query returning evaluation data MUST be scoped through it.

## Security invariants
- `role` must never be mass-assignable
- Every Livewire public method is a public HTTP endpoint — treat as such
- Every Livewire public property is client-writable — validate before use,
  whitelist anything that selects a record or a scope
- Every route with a bound model needs an object-level check, not just a role check
- `faculty_id` is derived via `department.faculty` accessor, never trusted from input
- `env()` only inside `config/*.php`; everywhere else `config()` (config is cached in prod)
- Upstream/imported data is untrusted input — map fields explicitly, never `create($row)`
- Cache only arrays and scalars: `cache.serializable_classes` is `false`, so a cached object comes back broken

## Performance invariants
- `wire:model.live` requires a comment justifying it. Default is deferred.
- Browsershot NEVER runs in a web request. Always a queued job on the `reports` queue.
- No queries inside Blade loops. Eager load in the component.
- No large arrays in Livewire public properties — they serialize to the client
  on every request. Use a cache key.
- Sessions, cache and queue use Redis.

## Commands
- Tests:            php artisan test
- Static analysis:  ./vendor/bin/phpstan analyse
- Style:            ./vendor/bin/pint --test
- Deps:             composer audit
- After deploy:     php artisan config:cache && php artisan queue:restart

## When reviewing
Report findings as a table (file, line, severity, issue, fix).
Do not change code unless explicitly asked.

## Testing
Pest. `php artisan test`.

Structure:
- tests/Unit/         pure logic (EvaluationScoring)
- tests/Feature/Security/     authorization, mass assignment, IDOR
- tests/Feature/Performance/  query-count budgets

Helper: `assertQueriesBelow(int $max, Closure $callback)` in tests/Pest.php

When fixing a security or performance finding:
1. Write a test that FAILS against the current code — verify it fails first
2. Fix the code
3. Verify the test passes
4. Commit test and fix together

Never commit a fix without a test that would have caught it.

What needs a test: security, performance (query budgets), logic (scoring,
imports, department scoping) and bugs that could quietly come back.
What doesn't: UI-only changes (layout, colour, copy, swapping markup for
Flux components with the same wire bindings) and removing unused code or
packages. Check those by opening the page.
