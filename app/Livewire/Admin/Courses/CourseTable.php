<?php

namespace App\Livewire\Admin\Courses;

use App\Models\Course;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Course list table (PowerGrid, SP3 theme). Read-only.
 *
 * A course belongs to MANY programmes (course_programme pivot): an MPU course
 * can sit in dozens. So the Programme and Faculty cells show the first few and
 * "+N more" (full list on hover and in the export), and the faculty /
 * programme filters match through the pivot (whereHas).
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName), whitelists sort fields against declared
 * columns and caps per-page via config('livewire-powergrid.max_per_page').
 * Each filter casts its value to an integer, or ignores it.
 */
final class CourseTable extends PowerGridComponent
{
    public string $tableName = 'course-table';

    public string $primaryKey = 'course_id';

    public string $sortField = 'course_name';

    /** How many programme codes / faculty names a cell shows before "+N more". */
    private const SHOWN = 3;

    public function boot(): void
    {
        // Route middleware + Livewire persistent middleware already restrict
        // this to admins. Checked again here because the table is its own
        // Livewire endpoint.
        abort_unless(auth()->user()?->isAdmin(), 403);

        parent::boot();
    }

    public function setUp(): array
    {
        return [
            PowerGrid::exportable('courses')
                ->type(Exportable::TYPE_XLS, Exportable::TYPE_CSV),

            PowerGrid::header()
                ->showSearchInput()
                ->showToggleColumns(),

            PowerGrid::footer()
                ->showPerPage(10, [10, 25, 50])
                ->showRecordCount(),
        ];
    }

    public function datasource(): Builder
    {
        // Programmes and their faculties: eager-loaded for the current page
        // only (2 queries in total). Counts: sub-selects in the main query.
        return Course::query()
            ->select('courses.course_id', 'courses.course_code', 'courses.course_name', 'courses.credit_hours')
            ->with(['programmes.faculty'])
            ->withCount(['programmes', 'teachingAssignments', 'enrollments']);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('course_id')
            ->add('course_code')
            ->add('course_name')
            ->add('credit_hours', fn (Course $c) => $c->credit_hours ?? '—')
            ->add('programme_summary', fn (Course $c) => $this->summary(
                $c->programmes->pluck('programme_code')->filter()->values(),
                $c->programmes->pluck('programme_name')->filter()->join(', '),
            ))
            ->add('faculty_summary', fn (Course $c) => $this->summary(
                $this->facultyNames($c),
                $this->facultyNames($c)->join(', '),
            ))
            ->add('programmes_count')
            ->add('teaching_assignments_count')
            ->add('enrollments_count')
            // Plain-text twins for export: full lists, no "+N more".
            ->add('programme_codes_text', fn (Course $c) => $c->programmes->pluck('programme_code')->filter()->join(', ') ?: '—')
            ->add('faculty_names_text', fn (Course $c) => $this->facultyNames($c)->join(', ') ?: '—');
    }

    public function columns(): array
    {
        return [
            Column::make('Course', 'course_name', 'courses.course_name')
                ->searchable()
                ->sortable(),

            Column::make('Code', 'course_code', 'courses.course_code')
                ->searchable()
                ->sortable(),

            Column::make('Credit hours', 'credit_hours', 'courses.credit_hours')
                ->sortable(),

            // Sorts by how many programmes the course is in.
            Column::make('Programmes', 'programme_summary', 'programmes_count')
                ->sortable()
                ->visibleInExport(false),

            Column::make('Faculty', 'faculty_summary')
                ->visibleInExport(false),

            Column::make('Assignments', 'teaching_assignments_count')
                ->sortable(),

            Column::make('Enrolments', 'enrollments_count')
                ->sortable(),

            // Export-only plain-text columns. Keep LAST: force-hidden columns get
            // a hidden header cell but no body cell.
            Column::make('Programmes', 'programme_codes_text')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Faculty', 'faculty_names_text')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('faculty_summary', 'faculty_id')
                ->dataSource($this->facultyOptions())
                ->optionValue('faculty_id')
                ->optionLabel('faculty_name')
                ->builder(function (Builder $query, mixed $value): void {
                    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

                    if ($id !== false && $id !== null) {
                        $query->whereHas('programmes', fn ($p) => $p->where('programmes.faculty_id', $id));
                    }
                }),

            Filter::select('programme_summary', 'programme_id')
                ->dataSource($this->programmeOptions())
                ->optionValue('programme_id')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

                    if ($id !== false && $id !== null) {
                        $query->whereHas('programmes', fn ($p) => $p->where('programmes.programme_id', $id));
                    }
                }),
        ];
    }

    public function noDataLabel(): string
    {
        return 'No courses found. Courses come from the CLIC fetch or the Data Import section.';
    }

    /**
     * First few values as text, then a "+N more" Flux badge; the full list is
     * in the cell's tooltip. Blade escapes every value.
     *
     * @param  Collection<int, string>  $values
     */
    private function summary(Collection $values, string $tooltip): HtmlString|string
    {
        if ($values->isEmpty()) {
            return '—';
        }

        return new HtmlString(Blade::render(<<<'BLADE'
            <span class="inline-flex flex-wrap items-center gap-1" title="{{ $tooltip }}">
                <span>{{ $shown }}</span>
                @if ($more > 0)
                    <flux:badge size="sm" color="zinc">+{{ $more }} more</flux:badge>
                @endif
            </span>
            BLADE, [
                'shown'   => $values->take(self::SHOWN)->join(', '),
                'more'    => max(0, $values->count() - self::SHOWN),
                'tooltip' => $tooltip,
            ]));
    }

    /** @return Collection<int, string> */
    private function facultyNames(Course $c): Collection
    {
        return $c->programmes->pluck('faculty.faculty_name')->filter()->unique()->values();
    }

    /** @return Collection<int, Faculty> */
    protected function facultyOptions(): Collection
    {
        return Faculty::query()
            ->orderBy('faculty_name')
            ->get(['faculty_id', 'faculty_name']);
    }

    /** @return Collection<int, array{programme_id: int, label: string}> */
    protected function programmeOptions(): Collection
    {
        return Programme::query()
            ->orderBy('programme_code')
            ->get(['programme_id', 'programme_code', 'programme_name'])
            ->map(fn (Programme $p) => [
                'programme_id' => $p->programme_id,
                'label'        => trim(($p->programme_code ?? '') . ' — ' . ($p->programme_name ?? ''), ' —'),
            ]);
    }
}
