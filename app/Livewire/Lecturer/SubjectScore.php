<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Spatie\Browsershot\Browsershot;
use App\Support\EvaluationScoring;
use App\Support\EvaluationStats;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Locked;

#[Title('Lecturer | SubjectScore ')]

class SubjectScore extends Component
{
    #[Locked] public $course_id;
    #[Locked] public $academic_sessions_id;
    #[Locked] public $lecturer_id;
    public $lecturer_name;
    public $subjectInfo;
    public $semesterInfo;
    public $evaluationSummary;
    public $overallStats;

    public function mount($course_id, $academic_sessions_id)
    {
        $this->course_id            = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;
        $this->lecturer_id          = $this->resolveLecturerId();

        $this->ensureAuthorized();
        $this->loadData();
    }

    /** The authenticated user's own lecturer_id. Never taken from the client. */
    private function resolveLecturerId(): int
    {
        $lecturer = DB::table('lecturers')
            ->where('users_id', Auth::id())
            ->first();

        abort_if(! $lecturer, 403, 'Lecturer profile not found.');

        return (int) $lecturer->lecturer_id;
    }

    private function ensureAuthorized(): void
    {
        // Re-derive rather than trust the property, even though it is #[Locked].
        abort_unless(
            $this->lecturer_id === $this->resolveLecturerId(),
            403,
            'You are not authorized to view this evaluation.'
        );

        $teaches = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($teaches, 403, 'You are not authorized to view this evaluation.');
    }

    private function loadData()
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
        if ($score >= 49) return 'text-teal-600';   // Cemerlang
        if ($score >= 37) return 'text-success';    // Amat Baik
        if ($score >= 25) return 'text-warning';    // Baik
        if ($score >= 13) return 'text-orange-600'; // Sederhana
        return 'text-danger';
    }

    public function getResponseRate()
    {
        if ($this->overallStats['enrolled_students'] > 0) {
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
                // question_text holds "1. Malay text\n1. English text" — keep the Malay line, drop the number
                $text = trim(explode("\n", $q->question_text)[0]);
                $text = preg_replace('/^\d+\.\s*/', '', $text);

                $rows[]      = ['text' => $text, 'avg' => (float) $q->avg_score];
                $chartBars[] = ['label' => $i + 1, 'avg' => (float) $q->avg_score];
            }

            $sectionRows[] = ['label' => $label, 'questions' => $rows];
        }

        // Faculty name for the report header
        $facultyName = DB::table('lecturers')
            ->join('departments', 'lecturers.department_id', '=', 'departments.department_id')
            ->join('faculty', 'departments.faculty_id', '=', 'faculty.faculty_id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->value('faculty.faculty_name');

        // Tarikh Pelaksanaan Soal Selidik — earliest submission for this course/session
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
            'performanceGrade' => $this->getPerformanceBand(),
            'surveyDate'       => $surveyDate
                ? \Carbon\Carbon::parse($surveyDate)->format('M-y')
                : null,
            'generatedAt'      => now(),
        ];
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

    public function exportToPdf()
    {

    $this->ensureAuthorized();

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
                'error'   => $e->getMessage(),
                'class'   => get_class($e),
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
        return view('livewire.lecturer.subjectscore');
    }
}
