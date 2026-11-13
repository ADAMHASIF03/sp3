<?php

namespace App\Livewire\Lecturer;

use App\Models\AcademicSession;
use App\Models\Teaching_Assigment;
use App\Support\LecturerTeaching;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * The logged-in lecturer's own teaching assignments (PowerGrid, SP3 theme).
 *
 * Scope: every query is limited to the lecturer resolved from auth() on each
 * request — never from a property, so the browser cannot ask for another
 * lecturer's rows. The "View results" link goes to SubjectScore, which runs
 * its own teaches-this-course check.
 *
 * Which courses: LecturerTeaching. In a student-selection session (262
 * onwards) a course appears only once a student has chosen this lecturer;
 * older sessions list every teaching assignment as before.
 *
 * Read-only: no checkboxes, bulk actions or export — a lecturer has nothing
 * to act on in bulk here. No student count either: that is on the
 * "View results" page.
 */
final class TeachingAssignmentTable extends PowerGridComponent
{
    public string $tableName = 'teaching-assignment-table';

    public string $primaryKey = 'id';

    // Newest session first.
    public string $sortField = 'academic_sessions.academic_year';

    public string $sortDirection = 'desc';

    public function boot(): void
    {
        // Route middleware (auth + lecturer) already applies; checked again
        // because the table is its own Livewire endpoint.
        $user = auth()->user();
        abort_unless($user?->role === 'Lecturer' && $user->lecturer !== null, 403);

        parent::boot();
    }

    /** The logged-in lecturer. Re-derived on every request. */
    protected function lecturerId(): int
    {
        return (int) auth()->user()->lecturer->lecturer_id;
    }

    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(10, [10, 25, 50])
                ->showRecordCount(),

            // No PowerGrid::responsive(): a plain table with no expandable
            // (chevron) rows. On narrow screens it scrolls sideways.
        ];
    }

    public function datasource(): Builder
    {
        $lecturerId = $this->lecturerId();

        // No student count here: the lecturer sees it on "View results".
        $query = Teaching_Assigment::query()
            ->leftJoin('courses', 'courses.course_id', '=', 'teaching_assignments.course_id')
            ->leftJoin('academic_sessions', 'academic_sessions.academic_sessions_id', '=', 'teaching_assignments.academic_sessions_id')
            ->where('teaching_assignments.lecturer_id', $lecturerId);

        LecturerTeaching::constrain($query);

        return $query->select(
                'teaching_assignments.*',
                'courses.course_code',
                'courses.course_name',
                'academic_sessions.term',
                'academic_sessions.academic_year',
                'academic_sessions.status as session_status',
                'academic_sessions.start_date',
                'academic_sessions.end_date',
            );
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('session_label', function (Teaching_Assigment $row) {
                $title = 'Semester ' . e($row->term ?? 'N/A') . ', ' . e($row->academic_year ?? 'N/A');

                $dates = $row->start_date && $row->end_date
                    ? Carbon::parse($row->start_date)->format('M d, Y') . ' – ' . Carbon::parse($row->end_date)->format('M d, Y')
                    : '';

                return new HtmlString(
                    '<div>' . $title . '</div>'
                    . ($dates !== '' ? '<div class="text-xs text-[var(--color-muted)]">' . e($dates) . '</div>' : '')
                );
            })
            ->add('status_badge', fn (Teaching_Assigment $row) => $row->session_status === 'Y'
                ? new HtmlString('<span class="inline-flex items-center gap-x-1.5 rounded-full bg-success-tint px-2.5 py-1 text-xs font-semibold text-success"><span class="inline-block size-1.5 rounded-full bg-success"></span>Active</span>')
                : new HtmlString('<span class="inline-flex items-center gap-x-1.5 rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300"><span class="inline-block size-1.5 rounded-full bg-zinc-500"></span>Inactive</span>'))
            ->add('course_code', fn (Teaching_Assigment $row) => $row->course_code ?? 'N/A')
            ->add('course_name', fn (Teaching_Assigment $row) => $row->course_name ?? 'N/A');
    }

    public function columns(): array
    {
        return [
            Column::make('Academic session', 'session_label', 'academic_sessions.academic_year')
                ->sortable(),

            Column::make('Status', 'status_badge', 'academic_sessions.status')
                ->sortable(),

            Column::make('Course code', 'course_code', 'courses.course_code')
                ->searchable()
                ->sortable(),

            Column::make('Course name', 'course_name', 'courses.course_name')
                ->searchable()
                ->sortable(),

            Column::action('Action'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status_badge', 'session_status')
                ->dataSource(collect([
                    ['value' => 'Y', 'label' => 'Active'],
                    ['value' => 'N', 'label' => 'Inactive'],
                ]))
                ->optionValue('value')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    if (in_array($value, ['Y', 'N'], true)) {
                        $query->where('academic_sessions.status', $value);
                    }
                }),

            Filter::select('session_label', 'academic_session')
                ->dataSource($this->sessionOptions())
                ->optionValue('academic_sessions_id')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

                    if ($id !== false && $id !== null) {
                        $query->where('teaching_assignments.academic_sessions_id', $id);
                    }
                }),
        ];
    }

    public function actions(Teaching_Assigment $row): array
    {
        return [
            Button::add('view')
                ->slot('View results')
                ->class('inline-flex items-center gap-x-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-brand-900 dark:bg-brand-300 dark:text-brand-900 dark:hover:bg-brand-200')
                ->route('lecturer.subjectscore', [
                    'course_id'            => $row->course_id,
                    'academic_sessions_id' => $row->academic_sessions_id,
                ]),
        ];
    }

    public function noDataLabel(): string
    {
        return 'No courses yet. In the current semester students choose their own lecturers, so a course appears here once a student chooses you. Contact the administrator if an older course is missing.';
    }

    /**
     * Only sessions this lecturer actually teaches in — the dropdown never
     * lists anything outside their own data.
     *
     * @return Collection<int, array{academic_sessions_id: int, label: string}>
     */
    protected function sessionOptions(): Collection
    {
        return AcademicSession::query()
            ->whereIn('academic_sessions_id', tap(
                Teaching_Assigment::query()->where('lecturer_id', $this->lecturerId()),
                fn ($q) => LecturerTeaching::constrain($q),
            )->select('academic_sessions_id'))
            ->orderByDesc('academic_year')
            ->orderByDesc('term')
            ->get(['academic_sessions_id', 'term', 'academic_year'])
            ->map(fn (AcademicSession $s) => [
                'academic_sessions_id' => $s->academic_sessions_id,
                'label'                => "Semester {$s->term}, {$s->academic_year}",
            ]);
    }
}
