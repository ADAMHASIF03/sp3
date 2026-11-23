<?php

namespace App\Livewire\Admin\Report;

use Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\DB;
use App\Livewire\Concerns\ExportsReportPdf;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;


/**
 * Admin → Reports → one report (lecturer × course × session).
 *
 * Security (CLAUDE.md): admin only, checked on every request (boot), not just
 * on the route. The three ids are #[Locked]: the browser can't switch which
 * report this page shows or exports. The report must exist (loadData()).
 */
#[Title('Admin | View Report')]
class ViewReport extends Component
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
    #[Locked] public $facultyName;
    #[Locked] public $subjectInfo;
    #[Locked] public $semesterInfo;
    #[Locked] public $evaluationSummary;
    #[Locked] public $overallStats;

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function mount($lecturer_id, $course_id, $academic_sessions_id)
    {
        $this->lecturer_id          = (int) $lecturer_id;
        $this->course_id            = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;

        $this->loadData();
    }

    protected function loadData(): void
    {
        $teaches = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($teaches, 404, 'Teaching assignment not found.');

        $lecturer = DB::table('lecturers')
            ->join('users', 'lecturers.users_id', '=', 'users.id')
            // Faculty comes from the lecturer directly — joining through departments
            // lost the faculty name for every untagged lecturer.
            ->leftJoin('faculty', 'lecturers.faculty_id', '=', 'faculty.faculty_id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->select('users.name as lecturer_name', 'lecturers.staff_number', 'faculty.faculty_name')
            ->first();

        $this->lecturer_name = $lecturer->lecturer_name ?? 'Unknown Lecturer';
        $this->staff_number  = $lecturer->staff_number ?? null;
        $this->facultyName   = $lecturer->faculty_name ?? null;

        $this->subjectInfo = DB::table('courses')
            ->where('course_id', $this->course_id)
            ->first();

        // With the programme type: two sessions can share a semester and year.
        $this->semesterInfo = DB::table('academic_sessions')
            ->leftJoin('programme_types', 'programme_types.id', '=', 'academic_sessions.programme_type_id')
            ->where('academic_sessions.academic_sessions_id', $this->academic_sessions_id)
            ->select('academic_sessions.*', 'programme_types.name as programme_type_name')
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

    public function getScoreBar($score)
    {
        if ($score >= 4.0) return 'bg-success';
        if ($score >= 3.0) return 'bg-warning';
        return 'bg-danger';
    }

    public function getResponseRate()
    {
        if (($this->overallStats['enrolled_students'] ?? 0) > 0) {
            return round(($this->overallStats['total_students'] / $this->overallStats['enrolled_students']) * 100, 1);
        }

        return 0;
    }

        /** Questions grouped by Bahagian, for on-screen display. */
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

    /** protected, not private: the ExportsReportPdf trait calls this. */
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

        $surveyDate = DB::table('evaluation')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->min('evaluated_at');

        return [
            'lecturername'     => $this->lecturer_name,
            'facultyName'      => $this->facultyName,
            'subjectInfo'      => $this->subjectInfo,
            'semesterInfo'     => $this->semesterInfo,
            'overallStats'     => $this->overallStats,
            'sectionRows'      => $sectionRows,
            'chartBars'        => $chartBars,
            'creditHours'         => $this->subjectInfo->credit_hours ?? null,
            // Jam Pertemuan Seminggu = credit hours (same source: courses.credit_hours)
            'contactHoursPerWeek' => $this->subjectInfo->credit_hours ?? null,
            'performanceGrade' => $this->getPerformanceBand(),
            'surveyDate'       => $surveyDate ? \Carbon\Carbon::parse($surveyDate)->format('M-y') : null,
            'generatedAt'      => now(),
        ];
    }

    // exportToPdf(), checkExport() and dismissExport() now live in the
    // ExportsReportPdf trait — the same three methods were copy-pasted across
    // this component, FacultyViewReport and (by inheritance) DepartmentViewReport,
    // which is how the un-queued Browsershot call ended up in three places.

    public function render()
    {
        return view('livewire.admin.report.view-report');
    }
}
