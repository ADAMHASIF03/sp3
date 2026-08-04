<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Teaching_Assigment;
use App\Models\AcademicSession;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use App\Models\Evaluate;
use App\Support\EvaluationScoring;
use Masmerise\Toaster\Toaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;

#[Title('Faculty Reports')]
class FacultyReportList extends Component
{
    use WithPagination;

    public $search = '';
    public $sortBy = 'name';
    public $academicSessionFilter = '';
    public $statusFilter = '';
    public $perPage = 10;


    // The dean's faculty — set once in mount(), never from user input.
    public $facultyId;

    public function mount()
    {
        $viewer = auth()->user()->lecturer;

        abort_unless($viewer?->can_view_department_reports, 403);
        abort_if(blank($viewer->department_id), 403, 'No department assigned.');

        $this->academicSessionFilter = '';
    }

    public function updatingSearch() { $this->resetPage(); }
    public function updatingSortBy() { $this->resetPage(); }
    public function updatingAcademicSessionFilter() { $this->resetPage(); }
    public function updatingStatusFilter() { $this->resetPage(); }

    public function clearAllFilters()
    {
        $this->search = '';
        $this->sortBy = 'name';
        $this->academicSessionFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    protected function buildReportQuery(): Builder
    {
    $scoped = fn ($q) => $q
        ->whereColumn('evaluation.lecturer_id', 'teaching_assignments.lecturer_id')
        ->whereColumn('evaluation.course_id', 'teaching_assignments.course_id')
        ->whereColumn('evaluation.academic_sessions_id', 'teaching_assignments.academic_sessions_id');

    $viewer = auth()->user()->lecturer;

    return Teaching_Assigment::query()
        ->with(['lecturer.user', 'lecturer.department.faculty', 'course', 'academicSession'])
        ->whereHas('lecturer', fn ($sub) => $sub->visibleTo($viewer))
        ->when($this->search, fn ($q) => $q->whereHas('lecturer.user',
            fn ($sub) => $sub->where('name', 'like', "%{$this->search}%")))
        ->when($this->academicSessionFilter, fn ($q) =>
            $q->where('academic_sessions_id', $this->academicSessionFilter))
        ->when($this->statusFilter !== '', fn ($q) => $q->whereHas('academicSession',
            fn ($sub) => $sub->where('status', $this->statusFilter)))
        ->when($this->sortBy === 'name', fn ($q) => $q
            ->leftJoin('lecturers', 'teaching_assignments.lecturer_id', '=', 'lecturers.lecturer_id')
            ->leftJoin('users', 'lecturers.users_id', '=', 'users.id')
            ->orderBy('users.name')
            ->select('teaching_assignments.*'))
        // addSelect AFTER the select() above — select() resets the column list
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

        if ($score >= 49) return 'text-green-600 dark:text-green-400';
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

    public function exportListToPdf()
    {
        if (blank($this->academicSessionFilter)) {
            Toaster::error('Please select an academic session before exporting.');
            return;
        }

        $viewer = auth()->user()->lecturer;
        $rows   = $this->buildReportQuery()->get();

        if ($rows->isEmpty()) {
            Toaster::error('No records to export for the selected filters.');
            return;
        }

        $faculty = DB::table('faculty')->where('faculty_id', $viewer->department?->faculty_id)->first();


        $session = DB::table('academic_sessions')
            ->where('academic_sessions_id', $this->academicSessionFilter)
            ->first();

        $department = DB::table('departments')
        ->where('department_id', $viewer->department_id)
        ->first();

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
            Log::error('Faculty report PDF failed', [
                'error' => $e->getMessage(),
                'class' => get_class($e),
                'department' => $viewer->department_id,
            ]);
            Toaster::error('Could not generate the report. Please try again.');
            return;
        }

        $filename = 'LaporanJabatan_'
            . str($department->code ?? 'jabatan')->slug('_') . '_'
            . str($session->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        return response()->streamDownload(fn () => print($pdf), $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    protected function departmentSummary(): array
    {
        $rows = $this->buildReportQuery()->get();   // all rows, not paginated

        $scored = $rows->filter(fn ($r) => (int) $r->respondent_count > 0);

        $avg = $scored->isEmpty()
            ? null
            : EvaluationScoring::normalize((float) $scored->avg('avg_score'));

        return [
            'average'        => $avg,
            'band'           => $avg !== null ? EvaluationScoring::performanceBand($avg) : null,
            'courses_total'  => $rows->count(),
            'courses_scored' => $scored->count(),
        ];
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

    public function render()
    {
        $academicSessions = AcademicSession::with('programmeType')
        ->orderBy('academic_year', 'desc')
        ->orderBy('term', 'asc')
        ->get();

        $rows = $this->buildReportQuery()->get();

        return view('livewire.lecturer.faculty-report-list', [
            'academicSessions' => $academicSessions,
            'reportData'       => $rows,
            'summary'          => $this->summaryFrom($rows),
        ]);
    }
}
