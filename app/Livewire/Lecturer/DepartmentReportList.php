<?php

namespace App\Livewire\Lecturer;

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Evaluate;
use App\Models\Teaching_Assigment;
use App\Livewire\Concerns\QueuesReportExports;
use App\Support\EvaluationScoring;
use App\Support\ReportListPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Masmerise\Toaster\Toaster;

/**
 * Department report list for the appointed Head of Department (KJ).
 *
 * Access comes ONLY from departments.head_lecturer_id, which only admin sets.
 * The department is re-derived from the logged-in user on every request —
 * never stored in a client-writable property.
 */
#[Title('Department Reports')]
class DepartmentReportList extends Component
{
    use WithPagination;
    use QueuesReportExports;

    public $search = '';
    public $academicSessionFilter = '';
    public $statusFilter = '';
    // Not user-selectable. Locked so the browser can't ask for 100,000 rows.
    #[Locked] public $perPage = 10;

    public function mount()
    {
        $this->department(); // 403s if the viewer is not an appointed HOD
    }

    /** The department the logged-in lecturer heads. Aborts if none. */
    protected function department(): Department
    {
        $department = auth()->user()?->lecturer?->headedDepartment()->with('faculty')->first();

        abort_unless($department, 403, 'Anda bukan Ketua Jabatan yang dilantik. Sila hubungi pentadbir sistem.');

        return $department;
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingAcademicSessionFilter() { $this->resetPage(); }
    public function updatingStatusFilter() { $this->resetPage(); }

    public function clearAllFilters()
    {
        $this->reset(['search', 'academicSessionFilter', 'statusFilter']);
        $this->resetPage();
    }

    protected function buildReportQuery(Department $department): Builder
    {
        $scoped = fn ($q) => $q
            ->whereColumn('evaluation.lecturer_id', 'teaching_assignments.lecturer_id')
            ->whereColumn('evaluation.course_id', 'teaching_assignments.course_id')
            ->whereColumn('evaluation.academic_sessions_id', 'teaching_assignments.academic_sessions_id');

        // Whitelist client-writable filters before they touch the query.
        $sessionId = filter_var($this->academicSessionFilter, FILTER_VALIDATE_INT) ?: null;
        $status    = in_array($this->statusFilter, ['Y', 'N'], true) ? $this->statusFilter : null;

        return Teaching_Assigment::query()
            ->inDepartment($department->department_id)
            ->with(['lecturer.user', 'course', 'academicSession'])
            ->when(filled($this->search), fn ($q) => $q->whereHas('lecturer.user',
                fn ($sub) => $sub->where('name', 'like', '%' . $this->search . '%')))
            ->when($sessionId, fn ($q) => $q->where('teaching_assignments.academic_sessions_id', $sessionId))
            ->when($status, fn ($q) => $q->whereHas('academicSession', fn ($sub) => $sub->where('status', $status)))
            ->leftJoin('lecturers', 'teaching_assignments.lecturer_id', '=', 'lecturers.lecturer_id')
            ->leftJoin('users', 'lecturers.users_id', '=', 'users.id')
            ->orderBy('users.name')
            ->select('teaching_assignments.*')
            // addSelect AFTER select() — select() resets the column list
            ->addSelect(['avg_score' => Evaluate::selectRaw('AVG(score)')->tap($scoped)])
            ->addSelect(['respondent_count' => Evaluate::selectRaw('COUNT(DISTINCT student_id)')->tap($scoped)]);
    }

    public function bandFor($avgScore, $respondents): string
    {
        if ((int) $respondents === 0) {
            return 'No Respondent';
        }

        return EvaluationScoring::performanceBand(EvaluationScoring::normalize((float) $avgScore));
    }

    public function bandColor($avgScore, $respondents): string
    {
        if ((int) $respondents === 0) {
            return 'text-gray-500 dark:text-neutral-400';
        }

        $score = (int) round(EvaluationScoring::normalize((float) $avgScore));

        if ($score >= 37) return 'text-green-600 dark:text-green-400';
        if ($score >= 25) return 'text-yellow-600 dark:text-yellow-400';
        return 'text-red-600 dark:text-red-400';
    }

    public function normalizedScore($avgScore, $respondents): ?float
    {
        if ((int) $respondents === 0) {
            return null;
        }

        return EvaluationScoring::normalize((float) $avgScore);
    }

    protected function summaryFrom($rows): array
    {
        $scored = $rows->filter(fn ($r) => (int) $r->respondent_count > 0);
        $avg = $scored->isEmpty() ? null
            : EvaluationScoring::normalize((float) $scored->avg('avg_score'));

        return [
            'average'        => $avg,
            'band'           => $avg !== null ? EvaluationScoring::performanceBand($avg) : null,
            'courses_total'  => $rows->count(),
            'courses_scored' => $scored->count(),
        ];
    }

    /** Department summary list for the KJ's own department. Queued, landscape. */
    public function exportListToPdf(): void
    {
        $department = $this->department();

        if (! filter_var($this->academicSessionFilter, FILTER_VALIDATE_INT)) {
            Toaster::error('Please select an academic session before exporting.');
            return;
        }

        $rows = $this->buildReportQuery($department)->get();

        if ($rows->isEmpty()) {
            Toaster::error('No records to export for the selected filters.');
            return;
        }

        $session = DB::table('academic_sessions')
            ->where('academic_sessions_id', (int) $this->academicSessionFilter)
            ->first();

        $filename = 'LaporanJabatan_'
            . str($department->code ?? 'jabatan')->slug('_') . '_'
            . str($session->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        $this->queueReportExport('pdf.faculty-report-list', [
            'rows'        => ReportListPdf::rows($rows),
            'summary'     => $this->summaryFrom($rows),
            'faculty'     => ReportListPdf::faculty($department->faculty),
            'department'  => ReportListPdf::department($department),
            'session'     => ReportListPdf::session($session),
            'generatedAt' => now(),
        ], $filename, landscape: true);
    }

    public function render()
    {
        $department = $this->department();
        $query      = $this->buildReportQuery($department);

        return view('livewire.lecturer.department-report-list', [
            'department'       => $department,
            'academicSessions' => AcademicSession::with('programmeType')
                ->orderBy('academic_year', 'desc')
                ->orderBy('term', 'asc')
                ->get(),
            'reportData'       => (clone $query)->paginate($this->perPage),
            'summary'          => $this->summaryFrom($query->get()),
        ]);
    }
}
