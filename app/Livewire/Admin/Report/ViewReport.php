<?php

namespace App\Livewire\Admin\Report;

use Livewire\Component;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;
use Masmerise\Toaster\Toaster;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;


#[Title('Admin | View Report')]
class ViewReport extends Component
{
    public $lecturer_id;
    public $course_id;
    public $academic_sessions_id;

    public $lecturer_name;
    public $staff_number;
    public $facultyName;
    public $subjectInfo;
    public $semesterInfo;
    public $evaluationSummary;
    public $overallStats;

    public function mount($lecturer_id, $course_id, $academic_sessions_id)
    {
        $this->lecturer_id          = (int) $lecturer_id;
        $this->course_id            = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;

        $this->loadData();
    }

    public function loadData()
    {
        $teaches = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($teaches, 404, 'Teaching assignment not found.');

        $lecturer = DB::table('lecturers')
            ->join('users', 'lecturers.users_id', '=', 'users.id')
            ->leftJoin('departments', 'lecturers.department_id', '=', 'departments.department_id')
            ->leftJoin('faculty', 'departments.faculty_id', '=', 'faculty.faculty_id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->select('users.name as lecturer_name', 'lecturers.staff_number', 'faculty.faculty_name')
            ->first();

        $this->lecturer_name = $lecturer->lecturer_name ?? 'Unknown Lecturer';
        $this->staff_number  = $lecturer->staff_number ?? null;
        $this->facultyName   = $lecturer->faculty_name ?? null;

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
        if ($score >= 4.0) return 'text-green-600 dark:text-green-400';
        if ($score >= 3.0) return 'text-yellow-600 dark:text-yellow-400';
        return 'text-red-600 dark:text-red-400';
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

        if ($score >= 49) return 'text-green-600 dark:text-green-400';
        if ($score >= 37) return 'text-green-600 dark:text-green-400';
        if ($score >= 25) return 'text-yellow-600 dark:text-yellow-400';
        return 'text-red-600 dark:text-red-400';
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

    private function buildReportData(): array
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
            'performanceGrade' => $this->getPerformanceBand(),
            'surveyDate'       => $surveyDate ? \Carbon\Carbon::parse($surveyDate)->format('M-y') : null,
            'generatedAt'      => now(),
        ];
    }

    public function exportToPdf()
    {
        if (($this->overallStats['total_students'] ?? 0) === 0) {
            Toaster::error('Cannot export — no students have responded to this evaluation yet.');
            return;
        }

        $html = view('pdf.evaluation-report', $this->buildReportData())->render();

        try {
            $pdf = Browsershot::html($html)
                ->format('A4')
                ->margins(10, 10, 10, 10)
                ->portrait()
                ->showBackground()
                ->pdf();
        } catch (\Throwable $e) {
            Log::error('Evaluation report PDF failed', [
                'error'    => $e->getMessage(),
                'class'    => get_class($e),
                'lecturer' => $this->lecturer_id,
                'course'   => $this->course_id,
            ]);
            Toaster::error('Could not generate the report. Please try again.');
            return;
        }

        $filename = 'LaporanSoalSelidik_'
            . str($this->subjectInfo->course_code ?? 'kursus')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        return response()->streamDownload(fn () => print($pdf), $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.report.view-report');
    }
}
