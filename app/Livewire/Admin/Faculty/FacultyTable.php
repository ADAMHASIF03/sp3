<?php

namespace App\Livewire\Admin\Faculty;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Builder;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Faculty list table (PowerGrid, SP3 theme). Read-only.
 *
 * Faculties come from upstream (CLIC / e-Campus imports), so nothing is
 * created, edited or deleted here.
 *
 * Every Livewire public property is client-writable. PowerGrid locks its own
 * keys (primaryKey, tableName), whitelists sort fields against declared
 * columns and caps per-page via config('livewire-powergrid.max_per_page').
 * There are no filters, so search is the only free-text input, and PowerGrid
 * binds it as a query parameter.
 */
final class FacultyTable extends PowerGridComponent
{
    public string $tableName = 'faculty-table';

    public string $primaryKey = 'faculty_id';

    public string $sortField = 'faculty_name';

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
            PowerGrid::exportable('faculties')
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
        // Counts are sub-selects in this one query (withCount), never read per row.
        return Faculty::query()
            ->select('faculty.faculty_id', 'faculty.faculty_code', 'faculty.faculty_name')
            ->withCount(['departments', 'programmes', 'lecturers']);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('faculty_id')
            ->add('faculty_code', fn (Faculty $f) => $f->faculty_code ?? '—')
            ->add('faculty_name')
            ->add('departments_count')
            ->add('programmes_count')
            ->add('lecturers_count');
    }

    public function columns(): array
    {
        return [
            Column::make('Code', 'faculty_code', 'faculty.faculty_code')
                ->searchable()
                ->sortable(),

            Column::make('Faculty', 'faculty_name', 'faculty.faculty_name')
                ->searchable()
                ->sortable(),

            Column::make('Departments', 'departments_count')
                ->sortable(),

            Column::make('Programmes', 'programmes_count')
                ->sortable(),

            Column::make('Lecturers', 'lecturers_count')
                ->sortable(),
        ];
    }

    public function noDataLabel(): string
    {
        return 'No faculties found. Faculties come from the CLIC fetch or the Data Import section.';
    }
}
