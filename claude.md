# E-Soal Selidik

Laravel + Livewire lecturer evaluation system for UIS.

## Roles
Admin, Lecturer, Student.
`student_lecturer_assignments` is the authoritative student↔lecturer pairing table.
Any query that returns evaluation data MUST be scoped through it.

## Security invariants
- `role` must never be mass-assignable
- Every Livewire public method is a public HTTP endpoint — treat as such
- Every route with a bound model needs an object-level check, not just a role check
- `faculty_id` is derived via `department.faculty` accessor, never trusted from input

## Testing
Pest. Run `php artisan test`.
