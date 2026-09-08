---
description: White-box security + performance audit of Livewire components
---

Audit every component in app/Livewire and its Blade view.

## Security
1. Every `public function` — is it authorized? Any authenticated user can call it
   directly, regardless of what the UI shows.
2. Every `public` property — the client can set it to anything before an action
   fires. Is it validated? Whitelisted if it selects a record or a scope?
3. Models bound in `mount()` — object-level check (policy/gate), or only role
   middleware?
4. `fill()`, `update($data)`, `create($data)` with unfiltered input.
5. Evaluation queries not scoped through `student_lecturer_assignments`.
6. Raw output `{!! !!}` on any user- or import-supplied field.

## Performance
7. Every `wire:model.live` — list it, say whether deferred would work.
8. Every `wire:poll` — interval, and how expensive the render is.
9. Queries in `render()` missing `with()` (N+1).
10. Public properties holding large arrays or collections.

Output one table: file, line, severity (critical/high/medium/low), issue, fix.
Report only — change nothing.
