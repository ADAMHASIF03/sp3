# E-Soal Selidik

Laravel 12 + Livewire 4 lecturer evaluation system for UIS.
(Laravel 13 upgrade planned: change this line once composer.json requires ^13.)
Apache / PHP-FPM / MariaDB. Pest for tests.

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
- Phasing out: livewire-toaster, Preline, skydash classes (migrate page by page).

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
