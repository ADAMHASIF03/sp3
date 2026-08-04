<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;
use Masmerise\Toaster\Toaster;
use Illuminate\Support\Facades\Log;

#[Title('Lecturer | Faculty Report')]
class FacultyViewReport extends Component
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
        // GATE 1: must be a flagged faculty-report viewer
        abort_unless(auth()->user()->isFacultyReportViewer(), 403,'You do not have access to faculty reports. Please contact your administrator.');
        $viewerFacultyId = auth()->user()->lecturer?->department?->faculty_id;
        abort_if(blank($viewerFacultyId), 403, 'Your lecturer profile has no faculty assigned.');

        $this->lecturer_id          = (int) $lecturer_id;
        $this->course_id            = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;

        // GATE 2: the TARGET lecturer must be in the viewer's own faculty.
        // Without this, changing the URL exposes any lecturer in the university.
        $targetFacultyId = DB::table('lecturers')
            ->where('lecturer_id', $this->lecturer_id)
            ->value('faculty_id');

        abort_if($targetFacultyId !== $viewerFacultyId, 403, 'This lecturer is not in your faculty.');

        $this->loadData();
    }

    public function loadData()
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

        $teaches = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($teaches, 403, 'You are not authorized to view this evaluation.');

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

        if ($score >= 49) return 'text-green-600 dark:text-green-400';
        if ($score >= 37) return 'text-green-600 dark:text-green-400';
        if ($score >= 25) return 'text-yellow-600 dark:text-yellow-400';
        if ($score >= 13) return 'text-orange-600';
        return 'text-red-600 dark:text-red-400';
    }

    public function getResponseRate()
    {
        if (($this->overallStats['enrolled_students'] ?? 0) > 0) {
            return round(($this->overallStats['total_students'] / $this->overallStats['enrolled_students']) * 100, 1);
        }
        return 0;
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
        return view('livewire.lecturer.faculty-view-report');
    }
}
