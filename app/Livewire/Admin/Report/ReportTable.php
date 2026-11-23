<?php

namespace App\Livewire\Admin\Report;

use App\Models\Teaching_Assigment;
use App\Support\AdminReportQuery;
use App\Support\DepartmentReportQuery;
use App\Support\EvaluationScoring;
use App\Support\StaffNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Components\SetUp\Exportable;
use PowerComponents\LivewirePowerGrid\Facades\Filter;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

/**
 * Admin → Reports list (PowerGrid, SP3 theme). Built like the HOD's
 * DepartmentReportTable, over every department.
 *
 *  - Admin only, checked in boot() on every request.
 *  - Rows come only from AdminReportQuery for the session / faculty /
 *    department the page chose. Those three are #[Locked]: the page sets
 *    them, and a change on the page remounts this table.
 *  - The row Actions menu (Flux dropdown, actionsFromView()) links to the
 *    report and dispatches "export this row" to the page, which owns the
 *    queued PDF export. This table never exports a PDF.
 *  - Excel / CSV export of the rows on screen (as on the HOD list), from the
 *    same scoped datasource. HTML cells export blank, so plain-text twins are
 *    declared as hidden, export-only columns at the end.
 */
final class ReportTable extends PowerGridComponent
{
    public string $tableName = 'admin-report-table';

    // users.id is joined in, so the key must be table-qualified for SQL and
    // read back from the row as plain `id`.
    public string $primaryKey = 'teaching_assignments.id';

    public ?string $primaryKeyAlias = 'id';

    public string $sortField = 'users.name';

    /** Chosen on the page. null = all. Only the page sets them. */
    #[Locked]
    public ?int $sessionId = null;

    #[Locked]
    public ?int $facultyId = null;

    #[Locked]
    public ?int $departmentId = null;

    /** Shortcuts the page's summary cards may apply. key => [filter column, value, pill label]. */
    private const QUICK_FILTERS = [
        'no-respondent' => ['band_badge', 'none', 'No respondent'],
    ];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        parent::boot();
    }

    public function setUp(): array
    {
        return [
            PowerGrid::exportable('laporan-penilaian')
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
        return AdminReportQuery::rows($this->facultyId, $this->departmentId, $this->sessionId);
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('id')
            ->add('lecturer_cell', fn (Teaching_Assigment $row) => $this->twoLine(
                $row->lecturer_name ?? 'No name',
                'Semester ' . ($row->term ?? '—') . ' · ' . ($row->academic_year ?? '—'),
            ))
            // Printed form (0135), same as the PDF. Stored value stays unpadded.
            ->add('staff_number', fn (Teaching_Assigment $row) => StaffNumber::display($row->staff_number) ?: '—')
            ->add('course_cell', fn (Teaching_Assigment $row) => $this->twoLine(
                $row->course_code ?? '—',
                $row->course_name ?? '',
            ))
            ->add('respondent_count', fn (Teaching_Assigment $row) => (int) $row->respondent_count)
            ->add('score_label', fn (Teaching_Assigment $row) => (int) $row->respondent_count === 0
                ? '—'
                : new HtmlString(Blade::render(
                    '<span class="font-semibold">{{ $score }}</span><span class="text-xs text-zinc-500 dark:text-zinc-400">/60</span>',
                    ['score' => number_format(EvaluationScoring::normalize((float) $row->avg_score), 2)],
                )))
            ->add('band_badge', fn (Teaching_Assigment $row) => $this->bandBadge($row->avg_score, (int) $row->respondent_count))
            ->add('session_label', fn (Teaching_Assigment $row) => 'Semester ' . ($row->term ?? '—') . ' · ' . ($row->academic_year ?? '—'))
            // Plain-text twins, export only.
            ->add('lecturer_name', fn (Teaching_Assigment $row) => $row->lecturer_name ?? '')
            ->add('course_code', fn (Teaching_Assigment $row) => $row->course_code ?? '')
            ->add('course_name', fn (Teaching_Assigment $row) => $row->course_name ?? '')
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

            Column::make('Respondents', 'respondent_count', 'respondent_count')
                ->sortable(),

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

            Column::action('Actions'),

            /*
             | Export-only plain-text columns. Keep these LAST: a force-hidden
             | column between visible ones shifts the later headers by one.
             */
            Column::make('Lecturer', 'lecturer_name')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            Column::make('Course code', 'course_code')
                ->hidden(isHidden: true, isForceHidden: true)
                ->visibleInExport(true),

            // Searchable even though hidden, so course names stay findable.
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

    /** Row Actions menu: view the report, or ask the page to export it. */
    public function actionsFromView(Teaching_Assigment $row): View
    {
        return view('livewire.admin.report.partials.report-actions', ['row' => $row]);
    }

    /** Applied from the page's "No respondent" card. Replaces other filters. */
    #[On('admin-report-quick-filter')]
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
        return 'No reports match these filters.';
    }

    /* ------------------------------------------------------------ helpers */

    /** Staff numbers are stored unpadded, so "0135" (as printed) searches for "135". */
    protected function beforeSearch(string $field, ?string $search): ?string
    {
        if ($field !== 'staff_number' || blank($search)) {
            return $search;
        }

        $normalized = StaffNumber::normalize($search);

        return $normalized === '' ? $search : $normalized;
    }

    private function twoLine(string $top, string $bottom): HtmlString
    {
        return new HtmlString(Blade::render(<<<'BLADE'
            <div>
                <div class="font-medium">{{ $top }}</div>
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $bottom }}</div>
            </div>
            BLADE, ['top' => $top, 'bottom' => $bottom]));
    }

    /** Same thresholds as the HOD list: ≥37 green, ≥25 amber, else red. */
    private function bandBadge(mixed $avgScore, int $respondents): HtmlString
    {
        if ($respondents === 0) {
            return $this->badge('No respondent', 'zinc');
        }

        $normalized = EvaluationScoring::normalize((float) $avgScore);
        $score      = (int) round($normalized);

        return $this->badge(EvaluationScoring::performanceBand($normalized), match (true) {
            $score >= 37 => 'green',
            $score >= 25 => 'amber',
            default      => 'red',
        });
    }

    private function badge(string $text, string $color): HtmlString
    {
        return new HtmlString(Blade::render(
            '<flux:badge size="sm" :color="$color">{{ $text }}</flux:badge>',
            ['text' => $text, 'color' => $color],
        ));
    }
}
