<?php

namespace App\Livewire\Admin\Lecturer;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Lecturer;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Lecturers → one lecturer.
 *
 * Profile (faculty, department, report access, account state), progress per
 * course this session, and the students paired with this lecturer
 * (student_lecturer_assignments, the authoritative pairing).
 *
 * Security (CLAUDE.md): admin only, checked on every request (boot), not just
 * on the route. $lecturer is a model property, so Livewire locks its id. The
 * filters are client-writable: courseId() only accepts a course this lecturer
 * has students in this session, statusValue() only 'pending' / 'done'.
 */
#[Title('Admin | Lecturer Detail')]
class LecturerShow extends Component
{
    use WithPagination;

    public Lecturer $lecturer;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** '' = all, 'pending' = not yet evaluated, 'done' = evaluated */
    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    #[Url(as: 'course', except: '')]
    public string $courseFilter = '';

    private const STATUSES = ['pending', 'done'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function mount(Lecturer $lecturer): void
    {
        $this->lecturer = $lecturer->load(['user', 'faculty', 'department', 'headedDepartment']);
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statusFilter', 'courseFilter'], true)) {
            $this->resetPage('studentsPage');
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'courseFilter']);
        $this->resetPage('studentsPage');
    }

    /** Jump the student list to "not yet evaluated", optionally for one course. */
    public function showPending(?int $courseId = null): void
    {
        $this->statusFilter = 'pending';
        $this->courseFilter = $courseId ? (string) $courseId : '';
        $this->resetPage('studentsPage');
    }

    /**
     * Has this pairing (student + lecturer + course + session) submitted?
     * evaluation stores one row per question, so EXISTS avoids counting
     * 12 rows per submission. Covered by the unique index on evaluation.
     */
    private const EVALUATED = 'EXISTS (SELECT 1 FROM evaluation e
        WHERE e.student_id = sla.student_id
          AND e.lecturer_id = sla.lecturer_id
          AND e.course_id = sla.course_id
          AND e.academic_sessions_id = sla.academic_sessions_id)';

    /**
     * Base query: every evaluation this lecturer is owed in the current session(s).
     * student_lecturer_assignments is the source of truth (same as the student's
     * EvaluateList), with J-prefix (non-evaluable) courses excluded.
     */
    private function pairingsQuery($sessionIds): Builder
    {
        return DB::table('student_lecturer_assignments as sla')
            ->join('courses as c', 'c.course_id', '=', 'sla.course_id')
            ->where('sla.lecturer_id', $this->lecturer->lecturer_id)
            ->whereIn('sla.academic_sessions_id', $sessionIds)
            ->whereRaw("UPPER(c.course_code) NOT LIKE 'J%'");
    }

    public function render()
    {
        // With the programme type: two sessions can share a semester and year
        // (e.g. Semester 2 · 2026/2027 for DIPLOMA and for ASASI).
        $sessions   = AcademicSession::current()->with('programmeType:id,name')->get();
        $sessionIds = $sessions->pluck('academic_sessions_id');

        $courses = Course::whereHas('teachingAssignments', function ($q) use ($sessionIds) {
            $q->where('lecturer_id', $this->lecturer->lecturer_id)
              ->whereIn('academic_sessions_id', $sessionIds);
        })->get(['course_id', 'course_name', 'course_code']);

        // ---- Per-course progress (one aggregate query) ----
        $courseStats = $this->pairingsQuery($sessionIds)
            ->select('c.course_id', 'c.course_code', 'c.course_name')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN ' . self::EVALUATED . ' THEN 1 ELSE 0 END) as evaluated')
            ->groupBy('c.course_id', 'c.course_code', 'c.course_name')
            ->orderBy('c.course_code')
            ->get();

        $totalPairings  = (int) $courseStats->sum('total');
        $evaluatedCount = (int) $courseStats->sum('evaluated');
        $pendingCount   = $totalPairings - $evaluatedCount;

        $uniqueStudents = $this->pairingsQuery($sessionIds)
            ->distinct()
            ->count('sla.student_id');

        // ---- Student list (filtered + paginated) ----
        // Filters: only values the page offers (a course in $courseStats, a known status).
        $courseId = $this->courseId($courseStats->pluck('course_id'));
        $status   = in_array($this->statusFilter, self::STATUSES, true) ? $this->statusFilter : null;

        $students = $this->pairingsQuery($sessionIds)
            ->join('student as s', 's.student_id', '=', 'sla.student_id')
            ->leftJoin('users as u', 'u.id', '=', 's.users_id')
            ->leftJoin('programmes as p', 'p.programme_id', '=', 's.programme_id')
            ->select([
                'sla.id',
                's.student_id',
                's.matric_number',
                'u.name as student_name',
                'u.email as student_email',
                'p.programme_code',
                'c.course_code',
                'c.course_name',
            ])
            ->selectRaw(self::EVALUATED . ' as has_evaluated')
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn ($w) => $w->where('u.name', 'like', $term)
                                       ->orWhere('s.matric_number', 'like', $term));
            })
            ->when($courseId !== null, fn ($q) => $q->where('sla.course_id', $courseId))
            ->when($status === 'pending', fn ($q) => $q->whereRaw('NOT ' . self::EVALUATED))
            ->when($status === 'done', fn ($q) => $q->whereRaw(self::EVALUATED))
            ->orderBy('c.course_code')
            ->orderBy('u.name')
            ->paginate(20, pageName: 'studentsPage');

        return view('livewire.admin.lecturer.lecturer-show', [
            'sessions'       => $sessions,
            'courses'        => $courses,
            'courseStats'    => $courseStats,
            'totalPairings'  => $totalPairings,
            'evaluatedCount' => $evaluatedCount,
            'pendingCount'   => $pendingCount,
            'uniqueStudents' => $uniqueStudents,
            'students'       => $students,
            'filtering'      => $this->search !== '' || $courseId !== null || $status !== null,
        ]);
    }

    /** The course filter as an id this lecturer has students in, or null (= all). */
    private function courseId($offered): ?int
    {
        $id = filter_var($this->courseFilter, FILTER_VALIDATE_INT);

        return $id !== false && $offered->contains($id) ? $id : null;
    }
}
