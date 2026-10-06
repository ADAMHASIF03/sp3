<?php

namespace App\Livewire\Admin\Report;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use App\Livewire\Concerns\QueuesReportExports;
use App\Support\ReportListPdf;
use Masmerise\Toaster\Toaster;
use App\Models\Teaching_Assigment;
use App\Models\Evaluate;
use App\Models\Faculty;
use App\Models\AcademicSession;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;
use App\Models\Department;

#[Title('Admin | Report')]
class ReportList extends Component
{
    use WithPagination;
    use QueuesReportExports;

    public $search = '';
    public $sortBy = 'name';
    public $facultyFilter = '';
    public $departmentFilter = '';
    public $academicSessionFilter = '';
    // Not user-selectable. Locked so the browser can't ask for 100,000 rows.
    #[Locked] public $perPage = 10;
    public $defaultSessionId = '';

    public function mount()
    {
        $this->academicSessionFilter = '';
        $this->defaultSessionId = '';
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingSortBy() { $this->resetPage(); }
    public function updatingAcademicSessionFilter() { $this->resetPage(); }
    public function updatedFacultyFilter()
    {
        $this->departmentFilter = '';
        $this->resetPage();
    }

    public function clearAllFilters()
    {
        $this->search = '';
        $this->facultyFilter = '';
        $this->departmentFilter = '';
        $this->academicSessionFilter = $this->defaultSessionId;
        $this->resetPage();
    }

    public function hasActiveFilters(): bool
    {
        return filled($this->search)
            || filled($this->facultyFilter)
            || filled($this->departmentFilter)
            || $this->academicSessionFilter !== $this->defaultSessionId;
    }

    protected function buildReportQuery(): Builder
    {
        $scoped = fn ($q) => $q
            ->whereColumn('evaluation.lecturer_id', 'teaching_assignments.lecturer_id')
            ->whereColumn('evaluation.course_id', 'teaching_assignments.course_id')
            ->whereColumn('evaluation.academic_sessions_id', 'teaching_assignments.academic_sessions_id');

        return Teaching_Assigment::query()
            ->with(['lecturer.user', 'lecturer.faculty', 'lecturer.department', 'department', 'course', 'academicSession'])
            ->when($this->search, fn ($q) => $q->whereHas('lecturer.user',
                fn ($sub) => $sub->where('name', 'like', "%{$this->search}%")))
            ->when($this->facultyFilter, fn ($q) => $q->whereHas('lecturer',
                fn ($sub) => $sub->where('faculty_id', (int) $this->facultyFilter)))
            // Same rule as the HOD report: current department for the active session,
            // saved department for closed sessions.
            ->when(filter_var($this->departmentFilter, FILTER_VALIDATE_INT), fn ($q) =>
                $q->inDepartment((int) $this->departmentFilter))
            ->when($this->academicSessionFilter, fn ($q) =>
                $q->where('teaching_assignments.academic_sessions_id', (int) $this->academicSessionFilter))
            ->leftJoin('lecturers', 'teaching_assignments.lecturer_id', '=', 'lecturers.lecturer_id')
            ->leftJoin('users', 'lecturers.users_id', '=', 'users.id')
            ->orderBy('users.name')
            ->select('teaching_assignments.*')
            ->addSelect(['avg_score' => Evaluate::selectRaw('AVG(score)')->tap($scoped)])
            ->addSelect(['respondent_count' => Evaluate::selectRaw('COUNT(DISTINCT student_id)')->tap($scoped)]);
        }

    public function normalizedScore($avgScore, $respondents): ?float
    {
        if ((int) $respondents === 0) {
            return null;
        }

        return EvaluationScoring::normalize((float) $avgScore);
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

        if ($score >= 49) return 'text-green-600 dark:text-green-400';
        if ($score >= 37) return 'text-green-600 dark:text-green-400';
        if ($score >= 25) return 'text-yellow-600 dark:text-yellow-400';
        return 'text-red-600 dark:text-red-400';
    }

    /**
     * Per-row export: the full Borang Soal Selidik for one lecturer/course/session.
     * Queued — see QueuesReportExports.
     */
    public function exportToPdf($assignmentId): void
    {
        $assignment = Teaching_Assigment::with(['lecturer.user', 'lecturer.faculty', 'course', 'academicSession'])
            ->findOrFail((int) $assignmentId);

        $data = $this->buildReportData($assignment);

        if ($data === null) {
            Toaster::error('Cannot export — no students have responded to this evaluation yet.');
            return;
        }

        $filename = 'LaporanSoalSelidik_'
            . str($assignment->course->course_code ?? 'kursus')->slug('_') . '_'
            . str($assignment->academicSession->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        // Same single-lecturer artefact the detail screens export, so the same
        // one-page layout. exportListToPdf() below is a different report and
        // keeps pdf.faculty-report-list.
        $this->queueReportExport('pdf.lecturer-evaluation-report', $data, $filename);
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

    /**
     * List export: the faculty summary table. Session AND faculty both required —
     * the paper form is headed with one faculty and one session. Queued, landscape.
     */
    public function exportListToPdf(): void
    {
        if (blank($this->academicSessionFilter) || blank($this->facultyFilter)) {
            Toaster::error('Please select both an academic session and a faculty before exporting.');
            return;
        }

        $rows = $this->buildReportQuery()->get();   // all rows — NOT paginated

        if ($rows->isEmpty()) {
            Toaster::error('No records to export for the selected filters.');
            return;
        }

        $session = DB::table('academic_sessions')
            ->where('academic_sessions_id', (int) $this->academicSessionFilter)
            ->first();
        $faculty = DB::table('faculty')->where('faculty_id', (int) $this->facultyFilter)->first();
        $department = $this->departmentFilter
            ? DB::table('departments')->where('department_id', (int) $this->departmentFilter)->first()
            : null;

        $filename = 'LaporanFakulti_'
            . str($faculty->faculty_code ?? 'faculty')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        $this->queueReportExport('pdf.faculty-report-list', [
            'rows'        => ReportListPdf::rows($rows),
            'summary'     => $this->summaryFrom($rows),
            'faculty'     => ReportListPdf::faculty($faculty),
            'department'  => ReportListPdf::department($department),
            'session'     => ReportListPdf::session($session),
            'generatedAt' => now(),
        ], $filename, landscape: true);
    }

    /**
     * Build the payload for pdf.lecturer-evaluation-report.
     * Returns null when there are no respondents.
     */
   private function buildReportData(Teaching_Assigment $assignment): ?array
    {
        $lecturerId = $assignment->lecturer_id;
        $courseId   = $assignment->course_id;
        $sessionId  = $assignment->academic_sessions_id;

        $overallStats = EvaluationStats::overall($lecturerId, $courseId, $sessionId);

        if ($overallStats['total_students'] === 0) {
            return null;
        }

        $summary  = EvaluationStats::perQuestion($lecturerId, $courseId, $sessionId);
        $sections = EvaluationStats::sections($summary);

        $surveyDate = DB::table('evaluation')
            ->where('lecturer_id', $lecturerId)
            ->where('course_id', $courseId)
            ->where('academic_sessions_id', $sessionId)
            ->min('evaluated_at');

        return [
            'lecturername'     => $assignment->lecturer?->user?->name ?? 'Unknown Lecturer',
            'facultyName'      => $assignment->lecturer?->faculty?->faculty_name,
            // Plain objects, not models: this array is serialised onto the queue.
            'subjectInfo'      => $assignment->course ? (object) $assignment->course->getAttributes() : null,
            'semesterInfo'     => $assignment->academicSession ? (object) $assignment->academicSession->getAttributes() : null,
            'creditHours'      => $assignment->course?->credit_hours,
            // Jam Pertemuan Seminggu = credit hours (same source: courses.credit_hours)
            'contactHoursPerWeek' => $assignment->course?->credit_hours,
            'overallStats'     => $overallStats,
            'sectionRows'      => $sections['sectionRows'],
            'chartBars'        => $sections['chartBars'],
            'performanceGrade' => EvaluationScoring::performanceBand($overallStats['total_score']),
            'surveyDate'       => $surveyDate ? \Carbon\Carbon::parse($surveyDate)->format('M-y') : null,
            'generatedAt'      => now(),
        ];
    }

    public function render()
    {
        $rows = $this->buildReportQuery()->get();

        return view('livewire.admin.report.reportlist', [
            'faculties' => Faculty::orderBy('faculty_name')->get(),
            'departments' => $this->facultyFilter
                ? Department::where('faculty_id', $this->facultyFilter)->orderBy('name')->get()
                : collect(),
            'academicSessions' => AcademicSession::with('programmeType')
                ->orderBy('academic_year', 'desc')
                ->orderBy('term', 'asc')
                ->get(),
            'reportData' => $this->buildReportQuery()->paginate($this->perPage),
            'summary'    => $this->summaryFrom($rows),
        ]);
    }
}
