<?php

namespace App\Livewire\Admin\Report;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Teaching_Assigment;
use App\Models\Faculty;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

#[Title('Admin | Report ')]
class ReportList extends Component
{
    use WithPagination;

    public $search = '';
    public $sortBy = 'name';
    public $facultyFilter = '';
    public $semesterFilter = '';
    public $perPage = 10;
    public $lecturer_name;
    public $statusFilter = '';

    public $subject_id;
    public $semester_id;
    public $lecturer_id;
    public $subjectInfo;
    public $semesterInfo;
    public $evaluationSummary;
    public $overallStats;
    public $sectionAverages = [];

   public function loadData()
    {

        $lecturer = DB::table('lecturers')
            ->join('users', 'lecturers.users_id', '=', 'users.id')
            ->where('lecturers.lecturer_id', $this->lecturer_id)
            ->select('users.name as lecturer_name')
            ->first();

        $this->lecturer_name = $lecturer ? $lecturer->lecturer_name : 'Unknown Lecturer';
        // Get subject information
        $this->subjectInfo = DB::table('subject')
            ->where('subject_id', $this->subject_id)
            ->first();

        // Get semester information
        $this->semesterInfo = DB::table('semester')
            ->where('semester_id', $this->semester_id)
            ->first();

        // Verify lecturer teaches this subject in this semester
        $teachingAssignment = DB::table('teaching_assignments')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->first();

        if (!$teachingAssignment) {
            abort(403, 'You are not authorized to view this evaluation.');
        }

        $sub = DB::table('evaluation')
            ->select('student_id', 'question_id', DB::raw('AVG(score) as student_score'))
            ->where('lecturer_id', $this->lecturer_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->groupBy('student_id', 'question_id');

        // Get evaluation summary grouped by questions
        $this->evaluationSummary = DB::table(DB::raw("({$sub->toSql()}) as s"))
            ->mergeBindings($sub) // keep parameter bindings
            ->join('question as q', 's.question_id', '=', 'q.question_id')
            ->select(
                'q.question_id',
                'q.question_text',
                'q.order_no',
                DB::raw('AVG(s.student_score) as avg_score'),
                DB::raw('COUNT(s.student_id) as total_responses'),
                DB::raw('MIN(s.student_score) as min_score'),
                DB::raw('MAX(s.student_score) as max_score'),
                DB::raw('STDDEV(s.student_score) as std_deviation')
            )
            ->groupBy('q.question_id', 'q.question_text', 'q.order_no')
            ->orderBy('q.order_no')
            ->get();


        // Calculate overall statistics
        $totalScore = DB::table('evaluation')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->sum('score');

        $totalResponses = DB::table('evaluation')
            ->where('lecturer_id', $this->lecturer_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->count();

        $maxPerAnswer = 5;

        // Raw average (scale 1..5)
        $rawAverage = $totalResponses > 0 ? $totalScore / $totalResponses : 0;

        // Normalize that average to a 0–60 scale
        $normalizedAverage60 = round(($rawAverage / $maxPerAnswer) * 60, 2);

        $this->overallStats = [
            'total_students' => DB::table('evaluation')
                ->where('lecturer_id', $this->lecturer_id)
                ->where('subject_id', $this->subject_id)
                ->where('semester_id', $this->semester_id)
                ->distinct('student_id')
                ->count(),

            'total_responses' => $totalResponses,

            'overall_average' => $totalResponses > 0 ? $totalScore / $totalResponses : 0,

            'total_score' => $normalizedAverage60,

            'enrolled_students' => DB::table('subject_enrollment')
                ->where('subject_id', $this->subject_id)
                ->where('semester_id', $this->semester_id)
                ->count()
        ];

        $this->sectionAverages = $this->calculateSectionAverages();

    }

    public function getScoreGrade($score)
    {
        if ($score >= 4.5) {
            return 'A+';
        }
        if ($score >= 4.0) {
            return 'A';
        }
        if ($score >= 3.5) {
            return 'B+';
        }
        if ($score >= 3.0) {
            return 'B';
        }
        if ($score >= 2.5) {
            return 'C+';
        }
        if ($score >= 2.0) {
            return 'C';
        }
        return 'D';
    }

    public function getScoreColor($score)
    {
        if ($score >= 4.0) {
            return 'text-green-600 dark:text-green-400';
        }
        if ($score >= 3.0) {
            return 'text-yellow-600 dark:text-yellow-400';
        }
        return 'text-red-600 dark:text-red-400';
    }

    public function getPerformanceGrade($average)
    {
        if ($average >= 60) {
            return 'Cemerlang';
        }
        if ($average >= 48) {
            return 'Amat Baik';
        }
        if ($average >= 36) {
            return 'Sederhana';
        }
        if ($average >= 24) {
            return 'Tidak Memenuhi Piawaian';
        }
        return 'Tidak Memenuhi Piawaian';
    }

    public function getPerformanceColor($average)
    {
        if ($average >= 60) {
            return 'text-green-600 dark:text-green-400';
        }
        if ($average >= 48) {
            return 'text-blue-600 dark:text-blue-400';
        }
        if ($average >= 36) {
            return 'text-yellow-600 dark:text-yellow-400';
        }
        return 'text-red-600 dark:text-red-400';
    }

    public function getPerformanceBgColor($average)
    {
        if ($average >= 60) {
            return 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100';
        }
        if ($average >= 48) {
            return 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100';
        }
        if ($average >= 36) {
            return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100';
        }
        return 'bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100';
    }

    public function exportToPdf($assignmentId)
    {
        try {
            // Load the assignment
            $assignment = Teaching_Assigment::with(['lecturer.user', 'lecturer.faculty', 'subject', 'semester'])->findOrFail($assignmentId);

            // Set the IDs for data loading
            $this->lecturer_id = $assignment->lecturer_id;
            $this->subject_id = $assignment->subject_id;
            $this->semester_id = $assignment->semester_id;

            // Load all the evaluation data (this populates all the properties)
            $this->loadData();

            // Calculate response rate
            $responseRate = $this->overallStats['enrolled_students'] > 0 ? round(($this->overallStats['total_students'] / $this->overallStats['enrolled_students']) * 100, 1) : 0;

            // Calculate section averages
            $sectionAverages = $this->calculateSectionAverages();

            $totalScore = $this->overallStats['total_score'] ?? 0;

            $data = [
                'lecturername' => $this->lecturer_name,
                'subjectInfo' => $this->subjectInfo,
                'semesterInfo' => $this->semesterInfo,
                'overallStats' => $this->overallStats,
                'evaluationSummary' => $this->evaluationSummary,
                'sectionAverages' => $sectionAverages,
                'responseRate' => $responseRate,
                'overallGrade' => $this->getScoreGrade($this->overallStats['overall_average'] ?? 0),
                'performanceGrade' => $this->getPerformanceGrade($totalScore),
                'performanceColor' => $this->getPerformanceColor($totalScore),
                'performanceBgColor' => $this->getPerformanceBgColor($totalScore),
            ];

            $filename = 'EvaluationReport_' . $this->lecturer_name . '_' . now()->format('d-m-Y') . '.pdf';

            // Render Blade view into HTML
            $html = view('pdf.evaluation-report', $data)->render();

            // Call external Node.js Puppeteer service
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
                ->timeout(env('PDF_TIMEOUT', 60))
                ->post(env('PDF_SERVICE_URL') . '/generate-pdf', [
                    'html' => $html,
                    'format' => 'A4',
                ]);

            if ($response->failed()) {
                Log::error('PDF Service failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                session()->flash('error', 'Failed to generate PDF. Please try again.');
                return;
            }

            $pdf = $response->body();

            return response()->streamDownload(
                function () use ($pdf) {
                    echo $pdf;
                },
                $filename,
                ['Content-Type' => 'application/pdf'],
            );
        } catch (\Exception $e) {
            Log::error('PDF Export Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            session()->flash('error', 'Failed to generate PDF: ' . $e->getMessage());
            return;
        }
    }

    // Add these helper methods to ReportList component
    private function calculateSectionAverages()
    {
        $sections = [
            'PENILAIAN KURSUS / COURSE EVALUATION' => ['start' => 1, 'end' => 2],
            'PENILAIAN PENGAJARAN / TEACHING EVALUATION' => ['start' => 3, 'end' => 10],
            'PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS' => ['start' => 11, 'end' => 12],
        ];

        $sectionAverages = [];

        foreach ($sections as $sectionName => $range) {
            $sectionQuestions = $this->evaluationSummary->filter(function ($item) use ($range) {
                return $item->order_no >= $range['start'] && $item->order_no <= $range['end'];
            });

            if ($sectionQuestions->count() > 0) {
                $avgScore = $sectionQuestions->avg('avg_score');

                $sectionAverages[] = [
                    'section_name' => $sectionName,
                    'average_score' => round($avgScore, 2),
                    'total_questions' => $sectionQuestions->count(),
                    'grade' => $this->getScoreGrade($avgScore),
                ];
            }
        }

        return $sectionAverages;
    }

    private function getResponseRate()
    {
        if ($this->overallStats['enrolled_students'] > 0) {
            return round(($this->overallStats['total_students'] / $this->overallStats['enrolled_students']) * 100, 1);
        }
        return 0;
    }

    public function generateChartImage()
    {
        $evaluationData = $this->evaluationSummary;

        if (empty($evaluationData)) {
            return null;
        }

        // Create chart data array for JavaScript
        $chartData = [
            'labels' => $evaluationData->pluck('order_no')->map(fn($q) => "Q{$q}")->toArray(),
            'scores' => $evaluationData->pluck('avg_score')->map(fn($s) => round($s, 2))->toArray(),
            'colors' => $evaluationData
                ->pluck('avg_score')
                ->map(function ($score) {
                    if ($score >= 4.0) {
                        return '#22c55e';
                    } // Green
                    if ($score >= 3.0) {
                        return '#f59e0b';
                    } // Yellow
                    return '#ef4444'; // Red
                })
                ->toArray(),
        ];

        return $chartData;
    }

    // section for funtion filter search and yada yada
    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingSortBy()
    {
        $this->resetPage();
    }

    public function updatingFacultyFilter()
    {
        $this->resetPage();
    }

    public function updatingSemesterFilter()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function clearAllFilters()
    {
        $this->search = '';
        $this->sortBy = 'name';
        $this->facultyFilter = '';
        $this->semesterFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    protected function buildReportQuery(): Builder
    {
        return Teaching_Assigment::query()
            ->with(['lecturer.user', 'lecturer.faculty', 'subject', 'semester'])
            ->when($this->search, fn($q) => $q->whereHas('lecturer.user', fn($sub) => $sub->where('name', 'like', "%{$this->search}%")))
            ->when($this->facultyFilter, fn($q) => $q->whereHas('lecturer', fn($sub) => $sub->where('faculty_id', $this->facultyFilter)))
            ->when($this->semesterFilter, fn($q) => $q->where('semester_id', $this->semesterFilter))
            // Add status filter for semesters
            ->when($this->statusFilter !== '', fn($q) => $q->whereHas('semester', fn($sub) => $sub->where('status', $this->statusFilter)))
            // example: sort by user name without breaking pagination
            ->when(
                $this->sortBy === 'name',
                fn($q) => $q->leftJoin('lecturers', 'teaching_assignments.lecturer_id', '=', 'lecturers.lecturer_id')->leftJoin('users', 'lecturers.users_id', '=', 'users.id')->orderBy('users.name')->select('teaching_assignments.*'), // keep only base columns
            );
    }

    public function render()
    {
        $faculties = Faculty::orderBy('faculty_name')->get();
        $semesters = Semester::orderBy('academic_year', 'desc')->orderBy('term', 'asc')->get();

        return view('livewire.admin.report.reportlist', [
            'faculties' => $faculties,
            'semesters' => $semesters,
            'reportData' => $this->buildReportQuery()->paginate($this->perPage),
        ]);
    }
}
