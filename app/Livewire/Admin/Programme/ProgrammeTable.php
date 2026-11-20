<?php

namespace App\Livewire\Admin\Programme;

use App\Models\Faculty;
use App\Models\Programme;
use App\Models\ProgrammeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Programme list table (PowerGrid, SP3 theme). Read-only.
 *
 * Replaces the hand-built search / faculty / type / level / sort toolbar of
 * the old ProgrammeList page with PowerGrid's own search, filters and sorting.
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName), whitelists sort fields against declared
 * columns and caps per-page via config('livewire-powergrid.max_per_page').
 * Each filter below uses a builder closure, so its value is cast or checked
 * against what the dropdown offers rather than trusted.
 */
final class ProgrammeTable extends PowerGridComponent
{
    public string $tableName = 'programme-table';

    public string $primaryKey = 'programme_id';

    public string $sortField = 'programme_name';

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
            PowerGrid::exportable('programmes')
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
        // Faculty name and programme type are joins, the course count a
        // sub-select: one query per page, nothing read per row. Programme types
        // are joined as a sub-select with renamed columns so their `id` cannot
        // clash with anything else in the query.
        $types = DB::table('programme_types')->select('id as pt_id', 'name as pt_name');

        return Programme::query()
            ->leftJoin('faculty', 'faculty.faculty_id', '=', 'programmes.faculty_id')
            ->leftJoinSub($types, 'pt', 'pt.pt_id', '=', 'programmes.programme_type_id')
            ->select('programmes.*', 'faculty.faculty_name', 'pt.pt_name as programme_type')
            ->withCount('courses');
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('programme_id')
            ->add('programme_name')
            ->add('programme_code')
            ->add('level', fn (Programme $p) => filled($p->level) ? $p->level : '—')
            // Flux badge (rendered here because PowerGrid cells are HTML strings; Blade escapes the value).
            ->add('programme_type_badge', fn (Programme $p) => $p->programme_type
                ? new HtmlString(Blade::render('<flux:badge size="sm" color="blue">{{ $type }}</flux:badge>', ['type' => $p->programme_type]))
                : '—')
            ->add('faculty_name', fn (Programme $p) => $p->faculty_name ?? '—')
            ->add('courses_count')
            // Plain-text twin for export: badge (HtmlString) cells export as blank.
            ->add('programme_type_text', fn (Programme $p) => $p->programme_type ?? '—');
    }

    public function columns(): array
    {
        return [
            Column::make('Programme', 'programme_name', 'programmes.programme_name')
                ->searchable()
                ->sortable(),

            Column::make('Code', 'programme_code', 'programmes.programme_code')
                ->searchable()
                ->sortable(),

            Column::make('Level', 'level', 'programmes.level')
                ->sortable(),

            Column::make('Type', 'programme_type_badge', 'pt.pt_name')
                ->sortable()
                ->visibleInExport(false),

            Column::make('Faculty', 'faculty_name', 'faculty.faculty_name')
                ->searchable()
                ->sortable(),

            Column::make('Courses', 'courses_count')
                ->sortable(),

            // Export-only plain-text column. Keep LAST: force-hidden columns get
            // a hidden header cell but no body cell.
            Column::make('Type', 'programme_type_text')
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
                        $query->where('programmes.faculty_id', $id);
                    }
                }),

            Filter::select('programme_type_badge', 'programme_type_id')
                ->dataSource($this->typeOptions())
                ->optionValue('id')
                ->optionLabel('name')
                ->builder(function (Builder $query, mixed $value): void {
                    $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

                    if ($id !== false && $id !== null) {
                        $query->where('programmes.programme_type_id', $id);
                    }
                }),

            Filter::select('level', 'level')
                ->dataSource($this->levelOptions())
                ->optionValue('value')
                ->optionLabel('label')
                ->builder(function (Builder $query, mixed $value): void {
                    // Only a level the dropdown actually offers.
                    if (is_string($value) && $this->levelOptions()->contains('value', $value)) {
                        $query->where('programmes.level', $value);
                    }
                }),
        ];
    }

    public function noDataLabel(): string
    {
        return 'No programmes found. Programmes come from the CLIC fetch or the Data Import section.';
    }

    /** @return Collection<int, Faculty> */
    protected function facultyOptions(): Collection
    {
        return Faculty::query()
            ->orderBy('faculty_name')
            ->get(['faculty_id', 'faculty_name']);
    }

    /** @return Collection<int, ProgrammeType> */
    protected function typeOptions(): Collection
    {
        return ProgrammeType::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return Collection<int, array{value: string, label: string}> */
    protected function levelOptions(): Collection
    {
        return once(fn () => Programme::query()
            ->whereNotNull('level')
            ->where('level', '!=', '')
            ->distinct()
            ->orderBy('level')
            ->pluck('level')
            ->map(fn (string $level) => ['value' => $level, 'label' => $level])
            ->values());
    }
}
