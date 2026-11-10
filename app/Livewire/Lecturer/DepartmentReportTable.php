<?php

namespace App\Livewire\Lecturer;

use App\Models\Department;
use App\Models\Teaching_Assigment;
use App\Support\DepartmentReportQuery;
use App\Support\EvaluationScoring;
use App\Support\StaffNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * KJ (Head of Department) report list — PowerGrid, SP3 theme.
 *
 * Who sees what:
 *   - Only an appointed HOD (departments.head_lecturer_id, set by admin) can
 *     load this table at all. Checked in boot() on every request.
 *   - Rows come only from DepartmentReportQuery, i.e. the HOD's own department
 *     under the inDepartment() rule. The department is re-derived from the
 *     logged-in user every request, never read from a property.
 *   - The Lecturer and Course filter dropdowns are built from that same scoped
 *     query, so they only ever list this department's lecturers and courses.
 *     Their values are cast to int and applied on top of the scope, so a
 *     foreign id from the browser simply matches nothing.
 *   - $sessionId is set once by the page and #[Locked].
 *
 * The page (DepartmentReportList) owns the session selector, the department
 * average cards and the PDF export; changing the session remounts this table.
 *
 * Row selection + Excel/CSV export (same as Admin → Department): PowerGrid
 * exports from this datasource, narrowed to the ticked rows, so an export can
 * never contain more than the KJ can already see. HTML cells (badges, the
 * two-line lecturer cell) export as blank, so plain-text twins of those
 * columns are declared below as hidden, export-only columns.
 */
final class DepartmentReportTable extends PowerGridComponent
{
    public string $tableName = 'department-report-table';

    // users.id is joined in, so the key must be table-qualified for SQL and
    // read back from the row as plain `id`.
    public string $primaryKey = 'teaching_assignments.id';

    public ?string $primaryKeyAlias = 'id';

    public string $sortField = 'users.name';

    /** Session chosen on the page (null = all sessions). Only the page sets it. */
    #[Locked]
    public ?int $sessionId = null;

    /**
     * Shortcuts the page's stat cards may apply ("Show these").
     * key => [filter column, filter value, pill label]. Anything else is ignored.
     */
    private const QUICK_FILTERS = [
        'no-respondent' => ['band_badge', 'none', 'No respondent'],
    ];

    public function boot(): void
    {
        $this->department(); // 403 unless the viewer is an appointed HOD

        parent::boot();
    }

    /** The department the logged-in lecturer heads. Memoised per request. */
    protected function department(): Department
    {
        return once(function () {
            $department = auth()->user()?->lecturer?->headedDepartment;

            abort_unless($department, 403, 'Anda bukan Ketua Jabatan yang dilantik. Sila hubungi pentadbir sistem.');

            return $department;
        });
    }

    public function setUp(): array
    {
        $this->showCheckBox('id');

        return [
            PowerGrid::exportable('laporan-jabatan')
                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV),

            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(10, [10, 25, 50])
                ->showRecordCount(),

            // No PowerGrid::responsive(): the KJ wants a plain table with no
            // expandable (chevron) rows. On narrow screens it scrolls sideways
            // (the theme's table container is overflow-x-auto).
        ];
    }

    public function datasource(): Builder
    {
        return DepartmentReportQuery::rows($this->department(), $this->sessionId);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('lecturer_name', fn (Teaching_Assigment $row) => $row->lecturer_name ?? 'N/A')
            ->add('lecturer_cell', fn (Teaching_Assigment $row) => new HtmlString(
                '<div class="font-medium">' . e($row->lecturer_name ?? 'N/A') . '</div>'
                . '<div class="text-xs text-[var(--color-muted)]">Sem ' . e($row->term ?? '—') . ', ' . e($row->academic_year ?? '—') . '</div>'
            ))
            // Printed form (0135), same as the PDF. Stored value stays unpadded.
            ->add('staff_number', fn (Teaching_Assigment $row) => StaffNumber::display($row->staff_number) ?: 'N/A')
            ->add('session_label', fn (Teaching_Assigment $row) => 'Sem ' . ($row->term ?? '—') . ', ' . ($row->academic_year ?? '—'))
            // Code on top, name underneath — one column instead of two, so the
            // table fits a normal screen without sideways scrolling.
            ->add('course_cell', fn (Teaching_Assigment $row) => new HtmlString(
                '<div class="font-medium">' . e($row->course_code ?? 'N/A') . '</div>'
                . '<div class="text-xs text-[var(--color-muted)]">' . e($row->course_name ?? 'N/A') . '</div>'
            ))
            ->add('course_code', fn (Teaching_Assigment $row) => $row->course_code ?? 'N/A')
            ->add('course_name', fn (Teaching_Assigment $row) => $row->course_name ?? 'N/A')
            ->add('respondent_count', fn (Teaching_Assigment $row) => (int) $row->respondent_count)
            ->add('score_label', fn (Teaching_Assigment $row) => (int) $row->respondent_count === 0
                ? new HtmlString('<span class="text-[var(--color-muted)]">—</span>')
                : new HtmlString(
                    '<span class="font-semibold">' . number_format(EvaluationScoring::normalize((float) $row->avg_score), 2) . '</span>'
                    . '<span class="text-xs text-[var(--color-muted)]">/60</span>'
                ))
            ->add('band_badge', fn (Teaching_Assigment $row) => $this->bandBadge($row->avg_score, (int) $row->respondent_count))
            // Plain-text twins for export only.
            ->add('score_value', fn (Teaching_Assigment $row) => (int) $row->respondent_count === 0
                ? ''
                : number_format(EvaluationScoring::normalize((float) $row->avg_score), 2))
            ->add('band_label', fn (Teaching_Assigment $row) => (int) $row->respondent_count === 0
                ? 'No respondent'
                : EvaluationScoring::performanceBand(EvaluationScoring::normalize((float) $row->avg_score)));
    }

    public function columns(): array
    {
        return [
            // Wraps instead of forcing the table wide; first to stay on small screens.
            Column::make('Lecturer', 'lecturer_cell', 'users.name')
                ->searchable()
                ->sortable()
                ->bodyAttribute('whitespace-normal! min-w-[12rem]')
                ->visibleInExport(false),

            Column::make('Staff no.', 'staff_number', 'lecturers.staff_number')
                ->searchable()
                ->sortable(),

            Column::make('Course', 'course_cell', 'courses.course_code')
                ->searchable()
                ->sortable()
                ->bodyAttribute('whitespace-normal! min-w-[14rem]')
                ->visibleInExport(false),

            Column::make('Average', 'score_label', 'avg_score')
                ->sortable()
                ->visibleInExport(false),

            Column::make('Performance level', 'band_badge')
                ->visibleInExport(false),

            // Hidden by default; the lecturer cell already shows the session.
            Column::make('Session', 'session_label', 'academic_sessions.academic_year')
                ->sortable()
                ->hidden(isHidden: true, isForceHidden: false)
                ->visibleInExport(true),

            Column::action('Action'),

            /*
             | Export-only plain-text columns. Keep these LAST.
             | PowerGrid renders a (display:none) header cell for a force-hidden
             | column but no body cell, and responsive mode hides header/body
             | cells by position (nth-child). A force-hidden column placed
             | between visible ones shifts every later header one place —
             | which put "Action" over the Respondents numbers.
             */
            Column::make('Lecturer', 'lecturer_name')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            // Not shown in the table (the KJ sees it inside each report), but
            // kept in the Excel/CSV export.
            Column::make('Respondents', 'respondent_count')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Course code', 'course_code')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            // Searchable even though hidden: search runs over every declared
            // searchable column, so course names stay findable.
            Column::make('Course name', 'course_name', 'courses.course_name')
                ->searchable()
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Average (/60)', 'score_value')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Performance level', 'band_label')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),
        ];
    }

    public function filters(): array
    {
        return [
            // Only this department's lecturers (for the chosen session).
            Filter::select('lecturer_cell', 'lecturer_id')
                ->dataSource($this->lecturerOptions())
                ->optionValue('lecturer_id')
                ->optionLabel('name')
                ->builder(function (Builder $query, mixed $value): void {
                    if (($id = $this->intOrNull($value)) !== null) {
                        $query->where('teaching_assignments.lecturer_id', $id);
                    }
                }),

            // Only courses taught by this department's lecturers.
            Filter::select('course_cell', 'course_id')
                ->dataSource($this->courseOptions())
                ->optionValue('course_id')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    if (($id = $this->intOrNull($value)) !== null) {
                        $query->where('teaching_assignments.course_id', $id);
                    }
                }),

            // Lives on "Performance level" now that Respondents is not a
            // column; that cell already shows "No respondent" for these rows.
            Filter::select('band_badge', 'respondents')
                ->dataSource(collect([
                    ['value' => 'has',  'label' => 'Has respondents'],
                    ['value' => 'none', 'label' => 'No respondent'],
                ]))
                ->optionValue('value')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    match (is_string($value) ? $value : null) {
                        'has'   => $query->whereExists(DepartmentReportQuery::hasEvaluations()),
                        'none'  => $query->whereNotExists(DepartmentReportQuery::hasEvaluations()),
                        default => null,
                    };
                }),
        ];
    }

    public function actions(Teaching_Assigment $row): array
    {
        return [
            // DepartmentViewReport re-checks the HOD and the department rule.
            Button::add('view')
                ->slot('View report')
                ->class('inline-flex items-center gap-x-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-brand-900 dark:bg-brand-300 dark:text-brand-900 dark:hover:bg-brand-200')
                ->route('lecturer.department-report.view', [
                    'lecturer_id'          => $row->lecturer_id,
                    'course_id'            => $row->course_id,
                    'academic_sessions_id' => $row->academic_sessions_id,
                ]),
        ];
    }

    /** Applied from the "Kursus dinilai" card. Replaces other filters. */
    #[On('department-report-quick-filter')]
    public function applyQuickFilter(string $filter): void
    {
        $quick = self::QUICK_FILTERS[$filter] ?? null;

        if ($quick === null) {
            return;
        }

        [$column, $value, $label] = $quick;

        $this->clearAllFilters();
        $this->putFilterRecord($column, 'select', $value, null, $label);
        $this->commitFilters();
    }

    /**
     * PowerGrid calls this for the staff_number column's search term. Staff
     * numbers are stored unpadded, so "0135" (as printed) must search for "135".
     */
    public function beforeSearchStaffNumber(?string $search): ?string
    {
        $normalized = StaffNumber::normalize($search);

        return $normalized === '' ? $search : $normalized;
    }

    public function noDataLabel(): string
    {
        return 'No teaching assignments match your filters for this department.';
    }

    /* ------------------------------------------------------------ helpers */

    /** Coloured pill: same thresholds as the old page (≥37 green, ≥25 amber, else red). */
    protected function bandBadge(mixed $avgScore, int $respondents): HtmlString
    {
        if ($respondents === 0) {
            return new HtmlString('<span class="inline-flex rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">No respondent</span>');
        }

        $normalized = EvaluationScoring::normalize((float) $avgScore);
        $score      = (int) round($normalized);

        $tone = match (true) {
            $score >= 37 => 'bg-success-tint text-success',
            $score >= 25 => 'bg-warning-tint text-warning',
            default      => 'bg-danger-tint text-danger',
        };

        return new HtmlString(
            '<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ' . $tone . '">'
            . e(EvaluationScoring::performanceBand($normalized))
            . '</span>'
        );
    }

    protected function intOrNull(mixed $value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        return $id === false ? null : $id;
    }

    /** @return Collection<int, array{lecturer_id: int, name: string}> */
    protected function lecturerOptions(): Collection
    {
        return DepartmentReportQuery::scope($this->department(), $this->sessionId)
            ->join('lecturers', 'lecturers.lecturer_id', '=', 'teaching_assignments.lecturer_id')
            ->join('users', 'users.id', '=', 'lecturers.users_id')
            ->distinct()
            ->orderBy('users.name')
            ->get(['lecturers.lecturer_id', 'users.name'])
            ->map(fn ($r) => ['lecturer_id' => (int) $r->lecturer_id, 'name' => (string) $r->name])
            ->values();
    }

    /** @return Collection<int, array{course_id: int, label: string}> */
    protected function courseOptions(): Collection
    {
        return DepartmentReportQuery::scope($this->department(), $this->sessionId)
            ->join('courses', 'courses.course_id', '=', 'teaching_assignments.course_id')
            ->distinct()
            ->orderBy('courses.course_code')
            ->get(['courses.course_id', 'courses.course_code', 'courses.course_name'])
            ->map(fn ($r) => ['course_id' => (int) $r->course_id, 'label' => "{$r->course_code} — {$r->course_name}"])
            ->values();
    }
}
