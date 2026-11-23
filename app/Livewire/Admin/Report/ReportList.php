<?php

namespace App\Livewire\Admin\Report;

use App\Livewire\Concerns\QueuesReportExports;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Teaching_Assigment;
use App\Support\AdminReportQuery;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;
use App\Support\ReportListPdf;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin → Reports. Built like the HOD's DepartmentReportList.
 *
 * This page owns the session / faculty / department selectors, the summary
 * cards and both PDF exports (one report, or the faculty list). The list is
 * ReportTable (PowerGrid), remounted with the chosen scope. The table, the
 * cards and the list PDF all read AdminReportQuery, so they always agree.
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint and every
 * public property is client-writable.
 *  - Both exports check the user is an admin.
 *  - The three selectors are only ever read through sessionId(), facultyId()
 *    and departmentId(), which accept only values the dropdowns offer.
 *  - Exports stay queued (QueuesReportExports, AllExportsAreQueuedTest).
 *
 * Performance: the summary cards are one aggregate query. The old page loaded
 * every teaching assignment of every session, with five relations each, on
 * every render, just to average them.
 */
#[Title('Admin | Report')]
class ReportList extends Component
{
    use QueuesReportExports;

    /** Selected session id ('' = all). Client-writable: read through sessionId(). */
    #[Url(as: 'session', except: '')]
    public $academicSessionFilter = '';

    /** Selected faculty id ('' = all). Client-writable: read through facultyId(). */
    #[Url(as: 'faculty', except: '')]
    public $facultyFilter = '';

    /** Selected department id ('' = all). Client-writable: read through departmentId(). */
    #[Url(as: 'department', except: '')]
    public $departmentFilter = '';

    public function mount(): void
    {
        // Open on a real session, not "All sessions": the cards mean something
        // and the faculty PDF needs one. Active first, then the newest.
        if (blank($this->academicSessionFilter)) {
            $this->academicSessionFilter = (string) ($this->sessions()->first()?->academic_sessions_id ?? '');
        }
    }

    public function updatedFacultyFilter(): void
    {
        $this->departmentFilter = '';
    }

    public function clearFilters(): void
    {
        $this->reset(['facultyFilter', 'departmentFilter']);
    }

    /* ------------------------------------------------------------ exports */

    /**
     * One report: the full Borang Soal Selidik for one lecturer/course/session.
     * From the table's row menu, or called directly. Queued.
     */
    #[On('report-export-row')]
    public function exportToPdf($assignmentId): void
    {
        $this->authorizeAdmin();

        $assignment = Teaching_Assigment::with(['lecturer.user', 'lecturer.faculty', 'course', 'academicSession'])
            ->findOrFail((int) $assignmentId);

        $data = $this->buildReportData($assignment);

        if ($data === null) {
            Flux::toast(text: 'Cannot export: no students have responded to this evaluation yet.', variant: 'danger');
            return;
        }

        $filename = 'LaporanSoalSelidik_'
            . str($assignment->course->course_code ?? 'kursus')->slug('_') . '_'
            . str($assignment->academicSession->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        // Same single-lecturer artefact the detail screens export.
        $this->queueReportExport('pdf.lecturer-evaluation-report', $data, $filename);
    }

    /**
     * The faculty list. Session AND faculty both required: the paper form is
     * headed with one faculty and one session. Queued, landscape.
     */
    public function exportListToPdf(): void
    {
        $this->authorizeAdmin();

        $sessionId    = $this->sessionId();
        $facultyId    = $this->facultyId();
        $departmentId = $this->departmentId();

        if ($sessionId === null || $facultyId === null) {
            Flux::toast(text: 'Please select an academic session and a faculty before exporting.', variant: 'danger');
            return;
        }

        $rows = AdminReportQuery::rows($facultyId, $departmentId, $sessionId)
            ->orderBy('users.name')
            ->get();   // all rows, not paginated: this is the printed list

        if ($rows->isEmpty()) {
            Flux::toast(text: 'No records to export for the selected filters.', variant: 'danger');
            return;
        }

        $session    = DB::table('academic_sessions')->where('academic_sessions_id', $sessionId)->first();
        $faculty    = DB::table('faculty')->where('faculty_id', $facultyId)->first();
        $department = $departmentId ? DB::table('departments')->where('department_id', $departmentId)->first() : null;

        $filename = 'LaporanFakulti_'
            . str($faculty->faculty_code ?? 'faculty')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        $this->queueReportExport('pdf.faculty-report-list', [
            'rows'        => ReportListPdf::rows($rows),
            'summary'     => AdminReportQuery::summary($facultyId, $departmentId, $sessionId),
            'faculty'     => ReportListPdf::faculty($faculty),
            'department'  => ReportListPdf::department($department),
            'session'     => ReportListPdf::session($session),
            'generatedAt' => now(),
        ], $filename, landscape: true);
    }

    /**
     * Payload for pdf.lecturer-evaluation-report. Null when nobody responded.
     * Plain values only: this array is serialised onto the queue.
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
            'lecturername'        => $assignment->lecturer?->user?->name ?? 'Unknown Lecturer',
            'facultyName'         => $assignment->lecturer?->faculty?->faculty_name,
            'subjectInfo'         => $assignment->course ? (object) $assignment->course->getAttributes() : null,
            'semesterInfo'        => $assignment->academicSession ? (object) $assignment->academicSession->getAttributes() : null,
            'creditHours'         => $assignment->course?->credit_hours,
            // Jam Pertemuan Seminggu = credit hours (same source: courses.credit_hours)
            'contactHoursPerWeek' => $assignment->course?->credit_hours,
            'overallStats'        => $overallStats,
            'sectionRows'         => $sections['sectionRows'],
            'chartBars'           => $sections['chartBars'],
            'performanceGrade'    => EvaluationScoring::performanceBand($overallStats['total_score']),
            'surveyDate'          => $surveyDate ? \Carbon\Carbon::parse($surveyDate)->format('M-y') : null,
            'generatedAt'         => now(),
        ];
    }

    /* ------------------------------------------------------------ view */

    public function render()
    {
        $sessionId    = $this->sessionId();
        $facultyId    = $this->facultyId();
        $departmentId = $this->departmentId();

        return view('livewire.admin.report.reportlist', [
            'isAdmin'      => (bool) auth()->user()?->isAdmin(),
            'sessions'     => $this->sessions(),
            'faculties'    => $this->faculties(),
            'departments'  => $this->departments($facultyId),
            'sessionId'    => $sessionId,
            'facultyId'    => $facultyId,
            'departmentId' => $departmentId,
            'summary'      => AdminReportQuery::summary($facultyId, $departmentId, $sessionId),
            // A new key remounts the table with the new scope (its props are #[Locked]).
            'tableKey'     => 'reports-' . ($sessionId ?? 'all') . '-' . ($facultyId ?? 'all') . '-' . ($departmentId ?? 'all'),
        ]);
    }

    /* ------------------------------------------------------------ helpers */

    /** Active first, then newest. Memoised per request. */
    protected function sessions(): Collection
    {
        return once(fn () => AcademicSession::with('programmeType:id,name')
            ->orderByRaw("CASE WHEN status = 'Y' THEN 0 ELSE 1 END")
            ->orderByDesc('academic_year')
            ->orderByDesc('term')
            ->get());
    }

    protected function faculties(): Collection
    {
        return once(fn () => Faculty::orderBy('faculty_name')->get(['faculty_id', 'faculty_code', 'faculty_name']));
    }

    protected function departments(?int $facultyId): Collection
    {
        return $facultyId === null
            ? new Collection()
            : Department::where('faculty_id', $facultyId)->orderBy('name')->get(['department_id', 'code', 'name']);
    }

    /** The session filter as an id the dropdown offers, or null (= all sessions). */
    protected function sessionId(): ?int
    {
        $id = $this->intOrNull($this->academicSessionFilter);

        return $id !== null && $this->sessions()->contains('academic_sessions_id', $id) ? $id : null;
    }

    protected function facultyId(): ?int
    {
        $id = $this->intOrNull($this->facultyFilter);

        return $id !== null && $this->faculties()->contains('faculty_id', $id) ? $id : null;
    }

    /** Only a department of the chosen faculty (the dropdown is empty until one is chosen). */
    protected function departmentId(): ?int
    {
        $id        = $this->intOrNull($this->departmentFilter);
        $facultyId = $this->facultyId();

        if ($id === null || $facultyId === null) {
            return null;
        }

        return Department::where('department_id', $id)->where('faculty_id', $facultyId)->exists() ? $id : null;
    }

    private function intOrNull(mixed $value): ?int
    {
        $id = is_scalar($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        return $id === false ? null : $id;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
