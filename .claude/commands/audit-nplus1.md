---
description: Find N+1 queries on the heaviest pages
---

For each of: student evaluation form, lecturer dashboard, KJ department report,
admin analytics:

1. Trace the query path from route → component → model → Blade.
2. Identify every relationship accessed inside a loop without eager loading.
3. Estimate query count for a realistic dataset (300 students, 40 lecturers).
4. Propose the `with()` / `withCount()` fix.

Then write a Pest regression test per page asserting a query-count ceiling.
Report only — change nothing until I approve.
