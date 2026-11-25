<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\DB;
use App\Livewire\Concerns\ExportsReportPdf;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;
use Livewire\Attributes\Locked;

#[Title('Lecturer | Faculty Report')]
class FacultyViewReport extends Component
{
    // Queues the PDF render on the `reports` queue rather than holding a
    // PHP-FPM worker for the length of a Chromium launch.
    // CLAUDE.md: "Browsershot NEVER runs in a web request."
    use ExportsReportPdf;

    #[Locked] public $lecturer_id;
    #[Locked] public $course_id;
    #[Locked] public $academic_sessions_id;
    // Display copies of the figures. #[Locked]: the browser can't rewrite them
    // (a forged PDF), and the export re-reads them anyway (ExportsReportPdf).
    #[Locked] public $lecturer_name;
    #[Locked] public $staff_number;
    #[Locked] public $subjectInfo;
    #[Locked] public $semesterInfo;
    #[Locked] public $evaluationSummary;
    #[Locked] public $overallStats;

    public function mount($lecturer_id, $course_id, $academic_sessions_id)
    {
        $this->lecturer_id          = (int) $lecturer_id;
        $this->course_id            = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;

        $this->ensureAuthorized();
        $this->loadData();
    }

    protected function ensureAuthorized(): void
    {
        $viewer = auth()->user()?->lecturer;

        // GATE 1: must be a flagged report viewer with a faculty of their own.
        abort_unless(
            auth()->user()?->isFacultyReportViewer(),
            403,
            'You do not have access to these reports. Please contact your administrator.'
        );
        abort_if(blank($viewer->faculty_id), 403, 'Your lecturer profile has no faculty assigned.');

        // GATE 2: the TARGET lecturer must be in the viewer's own faculty.
        // Scoped to faculty to match Lecturer::scopeVisibleTo — a viewer must never
        // be able to open a report their own listing would not show them.
        $targetFacultyId = DB::table('lecturers')
            ->where('lecturer_id', $this->lecturer_id)
            ->value('faculty_id');

        abort_if(
            blank($targetFacultyId) || (int) $targetFacultyId !== (int) $viewer->faculty_id,
            403,
            'This lecturer is not in your faculty.'
        );

        // GATE 3: the report must actually exist for this lecturer/course/session.
        $teaches = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($teaches, 403, 'You are not authorized to view this evaluation.');

        // GATE 4: the session's results must be released by the admin, the
        // same rule as FacultyReportList (Teaching_Assigment::resultsReleased).
        $released = DB::table('academic_sessions')
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->whereNotNull('results_released_at')
            ->exists();

        abort_unless($released, 403, 'Results for this session have not been released yet.');
    }

    protected function loadData(): void
    {
        $this->lecturer_name = DB::table('lecturers')
            ->join('users', 'lecturers.users_id', '=', 'users.id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->value('users.name') ?? 'Unknown Lecturer';

        $this->subjectInfo = DB::table('courses')
            ->where('course_id', $this->course_id)
            ->first();

        $this->semesterInfo = DB::table('academic_sessions')
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->first();

        $this->evaluationSummary = EvaluationStats::perQuestion(
            $this->lecturer_id, $this->course_id, $this->academic_sessions_id
        );

        $this->overallStats = EvaluationStats::overall(
            $this->lecturer_id, $this->course_id, $this->academic_sessions_id
        );
    }

    public function getScoreColor($score)
    {
        if ($score >= 4.0) return 'text-success';
        if ($score >= 3.0) return 'text-warning';
        return 'text-danger';
    }

    public function getScoreBar($score)
    {
        if ($score >= 4.0) return 'bg-success';
        if ($score >= 3.0) return 'bg-warning';
        return 'bg-danger';
    }

     public function sectionedQuestions(): array
    {
        $out = [];

        foreach (EvaluationScoring::SECTIONS as $label => $range) {
            $questions = $this->evaluationSummary
                ->filter(fn ($q) => $q->order_no >= $range['start'] && $q->order_no <= $range['end'])
                ->values();

            if ($questions->isEmpty()) {
                continue;
            }

            $out[] = [
                'label'     => $label,
                'questions' => $questions,
                'avg'       => round($questions->avg('avg_score'), 2),
            ];
        }

        return $out;
    }

    public function getPerformanceBand(): string
    {
        if (($this->overallStats['total_students'] ?? 0) === 0) {
            return 'No Respondent';
        }

        return EvaluationScoring::performanceBand($this->overallStats['total_score'] ?? 0);
    }

    public function getPerformanceColor($normalized)
    {
        $score = (int) round($normalized);

        // Same colours as the lecturer's own report (SubjectScore).
        if ($score >= 49) return 'text-teal-600';   // Cemerlang
        if ($score >= 37) return 'text-success';    // Amat Baik
        if ($score >= 25) return 'text-warning';    // Baik
        if ($score >= 13) return 'text-orange-600'; // Sederhana
        return 'text-danger';
    }

    public function getResponseRate()
    {
        if (($this->overallStats['enrolled_students'] ?? 0) > 0) {
            return round(($this->overallStats['total_students'] / $this->overallStats['enrolled_students']) * 100, 1);
        }
        return 0;
    }


    protected function buildReportData(): array
    {
        $sectionRows = [];
        $chartBars   = [];

        foreach (EvaluationScoring::SECTIONS as $label => $range) {
            $questions = $this->evaluationSummary
                ->filter(fn ($q) => $q->order_no >= $range['start'] && $q->order_no <= $range['end'])
                ->values();

            if ($questions->isEmpty()) {
                continue;
            }

            $rows = [];

            foreach ($questions as $i => $q) {
                $text = trim(explode("\n", $q->question_text)[0]);
                $text = preg_replace('/^\d+\.\s*/', '', $text);

                $rows[]      = ['text' => $text, 'avg' => (float) $q->avg_score];
                $chartBars[] = ['label' => $i + 1, 'avg' => (float) $q->avg_score];
            }

            $sectionRows[] = ['label' => $label, 'questions' => $rows];
        }

        // Faculty of the lecturer the report is ABOUT, not of whoever is
        // printing it — the header names the subject of the report.
        $facultyName = DB::table('lecturers')
            ->join('departments', 'lecturers.department_id', '=', 'departments.department_id')
            ->join('faculty', 'departments.faculty_id', '=', 'faculty.faculty_id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->value('faculty.faculty_name');

        $surveyDate = DB::table('evaluation')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->min('evaluated_at');

        return [
            'lecturername'     => $this->lecturer_name,
            'facultyName'      => $facultyName,
            'subjectInfo'      => $this->subjectInfo,
            'semesterInfo'     => $this->semesterInfo,
            'overallStats'     => $this->overallStats,
            'sectionRows'      => $sectionRows,
            'chartBars'        => $chartBars,
            'creditHours'      => $this->subjectInfo->credit_hours ?? null,
            // Jam Pertemuan Seminggu = credit hours (same source: courses.credit_hours)
            'contactHoursPerWeek' => $this->subjectInfo->credit_hours ?? null,
            'performanceGrade' => $this->getPerformanceBand(),
            'surveyDate'       => $surveyDate ? \Carbon\Carbon::parse($surveyDate)->format('M-y') : null,
            'generatedAt'      => now(),
        ];
    }

    /**
     * Exporting must clear the same gates as viewing.
     *
     * This is the hook the ExportsReportPdf trait calls before it queues
     * anything. DepartmentViewReport overrides ensureAuthorized() with the HOD
     * check, so it inherits this protection without touching that file — which
     * is exactly what the old copy-pasted exportToPdf() was relying on too.
     */
    protected function ensureExportAuthorized(): void
    {
        $this->ensureAuthorized();
    }

    public function render()
    {
        return view('livewire.lecturer.faculty-view-report');
    }
}
