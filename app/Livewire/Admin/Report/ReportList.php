<?php

namespace App\Livewire\Admin\Report;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;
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

    public $search = '';
    public $sortBy = 'name';
    public $facultyFilter = '';
    public $departmentFilter = '';
    public $academicSessionFilter = '';
    public $perPage = 10;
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
            ->with(['lecturer.user', 'lecturer.department.faculty', 'course', 'academicSession'])
            ->when($this->search, fn ($q) => $q->whereHas('lecturer.user',
                fn ($sub) => $sub->where('name', 'like', "%{$this->search}%")))
            ->when($this->facultyFilter, fn ($q) => $q->whereHas('lecturer.department',
                fn ($sub) => $sub->where('faculty_id', $this->facultyFilter)))
            ->when($this->departmentFilter, fn ($q) => $q->whereHas('lecturer',
                fn ($sub) => $sub->where('department_id', $this->departmentFilter)))
            ->when($this->academicSessionFilter, fn ($q) =>
                $q->where('academic_sessions_id', $this->academicSessionFilter))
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
     */
    public function exportToPdf($assignmentId)
    {
        $assignment = Teaching_Assigment::with(['lecturer.user', 'lecturer.faculty', 'course', 'academicSession'])
            ->findOrFail($assignmentId);

        $data = $this->buildReportData($assignment);

        if ($data === null) {
            Toaster::error('Cannot export — no students have responded to this evaluation yet.');
            return;
        }

        $html = view('pdf.evaluation-report', $data)->render();

        try {
            $pdf = Browsershot::html($html)
                ->format('A4')
                ->margins(10, 10, 10, 10)
                ->portrait()
                ->showBackground()
                ->pdf();
        } catch (\Throwable $e) {
            Log::error('Evaluation report PDF failed', [
                'error' => $e->getMessage(),
                'class' => get_class($e),
                'assignment' => $assignmentId,
            ]);
            Toaster::error('Could not generate the report. Please try again.');
            return;
        }

        $filename = ($department ? 'LaporanJabatan_' : 'LaporanFakulti_')
            . str($department->code ?? $faculty->faculty_code ?? 'report')->slug('_') . '_'
            . str($session->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        return response()->streamDownload(fn () => print($pdf), $filename, [
            'Content-Type' => 'application/pdf',
        ]);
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
     * the paper form is headed with one faculty and one session.
     */
    public function exportListToPdf()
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
        ->where('academic_sessions_id', $this->academicSessionFilter)
        ->first();
        $faculty = DB::table('faculty')->where('faculty_id', $this->facultyFilter)->first();
        $department = $this->departmentFilter
            ? DB::table('departments')->where('department_id', $this->departmentFilter)->first()
            : null;


        $html = view('pdf.faculty-report-list', [
            'rows'        => $rows,
            'summary'     => $this->summaryFrom($rows),
            'faculty'     => $faculty,
            'department'  => $department,
            'session'     => $session,
            'generatedAt' => now(),
        ])->render();

        try {
            $pdf = Browsershot::html($html)
                ->format('A4')
                ->landscape()
                ->margins(10, 10, 10, 10)
                ->showBackground()
                ->pdf();
        } catch (\Throwable $e) {
            Log::error('Faculty list PDF failed', ['error' => $e->getMessage(), 'class' => get_class($e)]);
            Toaster::error('Could not generate the report. Please try again.');
            return;
        }

        $filename = 'LaporanFakulti_'
            . str($faculty->faculty_code ?? 'faculty')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        return response()->streamDownload(fn () => print($pdf), $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Build the payload for pdf.evaluation-report.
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
            'subjectInfo'      => $assignment->course,
            'semesterInfo'     => $assignment->academicSession,
            'creditHours'      => $assignment->course?->credit_hours,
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
