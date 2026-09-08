---
description: Full white-box security pass
---

Work through, reporting findings only:

1. `composer audit` — known CVEs in dependencies
2. Mass assignment: every `$fillable` / `$guarded`, especially on User
3. Authorization: every route and Livewire action — object-level or role-only?
4. IDOR: every place a model is loaded from a client-supplied id
5. SQL injection: any `DB::raw`, `whereRaw`, or interpolated query
6. XSS: every `{!! !!}`
7. Secrets: any credential in code or committed config; `env()` used outside config/
8. File handling: CSV import paths, upload validation, path traversal
9. `APP_DEBUG` handling, error pages, what leaks in a 500
10. Rate limiting on login, activation, password reset, and the sync trigger

Table output: severity, file:line, issue, exploit scenario, fix.
Cross-check against the security invariants in CLAUDE.md.
