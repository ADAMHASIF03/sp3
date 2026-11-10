<?php

namespace App\Livewire\Admin\Department;

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Department list table (PowerGrid trial page).
 *
 * Departments are SP3-owned (CLIC has no department data), but this table is
 * read-only: the only change an admin makes from here is appointing the HOD,
 * and that happens in the parent DepartmentList, which already holds the
 * appoint modal and its validation. The row button only dispatches the
 * department id; DepartmentList re-checks admin and re-loads the record.
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName), whitelists sort fields against declared
 * columns and caps per-page via config('livewire-powergrid.max_per_page').
 * The filters below use builder closures so their values are cast and
 * whitelisted here rather than trusted.
 */
final class DepartmentTable extends PowerGridComponent
{
    public string $tableName = 'department-table';

    public string $primaryKey = 'department_id';

    public string $sortField = 'name';

    /**
     * Filters the page's stat cards may apply ("Show these").
     * key => [filter column, filter value, pill label]. The card sends only
     * the key; anything not listed here is ignored.
     */
    private const QUICK_FILTERS = [
        'no-hod'       => ['head_name', 'none', 'Not appointed'],
        'no-lecturers' => ['lecturers_label', 'none', 'No lecturers'],
    ];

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
        $this->showCheckBox('department_id');

        return [
            PowerGrid::exportable('departments')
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
        return Department::query()
            ->leftJoin('faculty', 'faculty.faculty_id', '=', 'departments.faculty_id')
            ->select('departments.*', 'faculty.faculty_name')
            ->withCount('lecturers')
            ->with('head.user');
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('department_id')
            ->add('code')
            ->add('name')
            ->add('faculty_name', fn (Department $d) => $d->faculty_name ?? '—')
            ->add('lecturers_count')
            ->add('lecturers_label', fn (Department $d) => $d->lecturers_count > 0
                ? (string) $d->lecturers_count
                : new HtmlString('<span class="inline-flex rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800 dark:bg-amber-800/30 dark:text-amber-400">None</span>'))
            ->add('head_name', fn (Department $d) => $d->head
                ? ($d->head->user?->name ?? '—')
                : new HtmlString('<span class="inline-flex rounded-full bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">Not appointed</span>'))
            ->add('head_staff_number', fn (Department $d) => $d->head?->staff_number ?? '—')
            // Plain-text twin for export: badge (HtmlString) cells export as blank.
            ->add('head_name_text', fn (Department $d) => $d->head ? ($d->head->user?->name ?? '—') : 'Not appointed');
    }

    public function columns(): array
    {
        return [
            Column::make('Code', 'code', 'departments.code')
                ->searchable()
                ->sortable(),

            Column::make('Department', 'name', 'departments.name')
                ->searchable()
                ->sortable(),

            Column::make('Faculty', 'faculty_name', 'faculty.faculty_name')
                ->sortable(),

            Column::make('Lecturers', 'lecturers_label', 'lecturers_count')
                ->sortable()
                ->visibleInExport(false),

            Column::make('Head of Department', 'head_name')
                ->visibleInExport(false),

            // Hidden by default; admins can switch it on from the column toggle.
            Column::make('HOD staff no.', 'head_staff_number')
                ->hidden(isHidden: true, isForceHidden: false),

            Column::action('Action'),

            // Export-only plain-text columns (badges export as blank cells).
            // Keep LAST: force-hidden columns get a hidden header cell but no
            // body cell, which shifts columns if responsive mode is turned on.
            Column::make('Lecturers', 'lecturers_count')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Head of Department', 'head_name_text')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('faculty_name', 'faculty_id')
                ->dataSource($this->facultyOptions())
                ->optionValue('faculty_id')
                ->optionLabel('faculty_name')
                ->builder(function (Builder $query, mixed $value): void {
                    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

                    if ($id !== false && $id !== null) {
                        $query->where('departments.faculty_id', $id);
                    }
                }),

            Filter::select('head_name', 'hod_status')
                ->dataSource(collect([
                    ['value' => 'appointed', 'label' => 'Appointed'],
                    ['value' => 'none',      'label' => 'Not appointed'],
                ]))
                ->optionValue('value')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    match (is_string($value) ? $value : null) {
                        'appointed' => $query->whereNotNull('departments.head_lecturer_id'),
                        'none'      => $query->whereNull('departments.head_lecturer_id'),
                        default     => null,
                    };
                }),

            Filter::select('lecturers_label', 'lecturer_status')
                ->dataSource(collect([
                    ['value' => 'has',  'label' => 'Has lecturers'],
                    ['value' => 'none', 'label' => 'No lecturers'],
                ]))
                ->optionValue('value')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    match (is_string($value) ? $value : null) {
                        'has'   => $query->has('lecturers'),
                        'none'  => $query->doesntHave('lecturers'),
                        default => null,
                    };
                }),
        ];
    }

    public function actions(Department $row): array
    {
        return [
            Button::add('appoint')
                ->slot($row->head_lecturer_id ? 'Change HOD' : 'Appoint HOD')
                ->class('inline-flex items-center gap-x-1.5 rounded-lg border border-brand-800 px-3 py-1.5 text-sm font-medium text-brand-800 transition hover:bg-brand-800 hover:text-white dark:border-brand-300 dark:text-brand-300 dark:hover:bg-brand-300 dark:hover:text-brand-900')
                ->dispatch('department-appoint', ['departmentId' => $row->department_id]),
        ];
    }

    /**
     * Applied from a stat card on the Department page. Replaces any other
     * filters so the table shows exactly the departments the card counted.
     */
    #[On('department-quick-filter')]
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

    public function noDataLabel(): string
    {
        return 'No departments found. Import departments via the Data Import section.';
    }

    /** @return Collection<int, Faculty> */
    protected function facultyOptions(): Collection
    {
        return Faculty::query()
            ->orderBy('faculty_name')
            ->get(['faculty_id', 'faculty_name']);
    }
}
