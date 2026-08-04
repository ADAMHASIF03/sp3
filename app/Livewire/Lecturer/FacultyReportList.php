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
        abort_unless(auth()->user()->isFacultyReportViewer(), 403);

        $this->facultyId = auth()->user()->lecturer?->faculty_id;
        abort_if(blank($this->facultyId), 403, 'Your lecturer profile has no faculty assigned.');

        // Default to the active session so Export works without a click
        $this->academicSessionFilter = AcademicSession::where('status', 'Y')
            ->value('academic_sessions_id') ?? '';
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

    return Teaching_Assigment::query()
        ->with(['lecturer.user', 'lecturer.faculty', 'lecturer.department', 'course', 'academicSession'])
        ->whereHas('lecturer', fn ($sub) => $sub->where('faculty_id', $this->facultyId))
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

        $rows = $this->buildReportQuery()->get();   // all rows, not paginated

        if ($rows->isEmpty()) {
            Toaster::error('No records to export for the selected filters.');
            return;
        }

        $faculty = DB::table('faculty')->where('faculty_id', $this->facultyId)->first();
        $session = DB::table('academic_sessions')
            ->where('academic_sessions_id', $this->academicSessionFilter)
            ->first();

        $html = view('pdf.faculty-report-list', [
            'rows'        => $rows,
            'faculty'     => $faculty,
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
                'error'   => $e->getMessage(),
                'class'   => get_class($e),
                'faculty' => $this->facultyId,
            ]);
            Toaster::error('Could not generate the report. Please try again.');
            return;
        }

        $filename = 'LaporanFakulti_'
            . str($faculty->faculty_code ?? 'faculty')->slug('_') . '_'
            . str($session->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        return response()->streamDownload(fn () => print($pdf), $filename, [
            'Content-Type' => 'application/pdf',
        ]);
}

    public function render()
    {
        $academicSessions = AcademicSession::orderBy('academic_year', 'desc')->orderBy('term', 'asc')->get();

        return view('livewire.lecturer.faculty-report-list', [
            'academicSessions' => $academicSessions,
            'reportData' => $this->buildReportQuery()->paginate($this->perPage),
        ]);
    }
}
