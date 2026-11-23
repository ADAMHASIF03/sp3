<?php

namespace App\Livewire\Admin\Student;

use App\Models\AcademicSession;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Students → one student. Same layout as the lecturer page.
 *
 * Profile (programme, type, faculty, account state), then for each course the
 * student is enrolled in this session: the lecturer(s) they are paired with
 * (student_lecturer_assignments, the authoritative pairing) and whether they
 * have evaluated them. One query for the whole table.
 *
 * Security (CLAUDE.md): admin only, checked on every request (boot), not just
 * on the route. $student is a model property, so Livewire locks its id. No
 * client-writable state.
 */
#[Title('Admin | Student Detail')]
class StudentShow extends Component
{
    public Student $student;

    /** Has this pairing submitted? evaluation stores one row per question, so EXISTS. */
    private const EVALUATED = 'EXISTS (SELECT 1 FROM evaluation e
        WHERE e.student_id = sla.student_id
          AND e.lecturer_id = sla.lecturer_id
          AND e.course_id = sla.course_id
          AND e.academic_sessions_id = sla.academic_sessions_id)';

    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function mount(Student $student): void
    {
        $this->student = $student->load(['user', 'programme.faculty', 'programme.programmeType']);
    }

    public function render()
    {
        $session = AcademicSession::currentFor($this->student->programme?->programme_type_id);
        $session?->load('programmeType:id,name');

        // One row per enrolled course × paired lecturer. A course with no
        // pairing yet still shows (lecturer_id NULL): the student has not
        // chosen a lecturer for it.
        $rows = $session
            ? DB::table('subject_enrollment as se')
                ->join('courses as c', 'c.course_id', '=', 'se.course_id')
                ->leftJoin('student_lecturer_assignments as sla', function ($j) {
                    $j->on('sla.student_id', '=', 'se.student_id')
                      ->on('sla.course_id', '=', 'se.course_id')
                      ->on('sla.academic_sessions_id', '=', 'se.academic_sessions_id');
                })
                ->leftJoin('lecturers as l', 'l.lecturer_id', '=', 'sla.lecturer_id')
                ->leftJoin('users as u', 'u.id', '=', 'l.users_id')
                ->where('se.student_id', $this->student->student_id)
                ->where('se.academic_sessions_id', $session->academic_sessions_id)
                ->select('c.course_id', 'c.course_code', 'c.course_name', 'sla.lecturer_id', 'u.name as lecturer_name')
                ->selectRaw('CASE WHEN sla.lecturer_id IS NULL THEN 0 WHEN ' . self::EVALUATED . ' THEN 1 ELSE 0 END AS has_evaluated')
                ->orderBy('c.course_code')
                ->orderBy('u.name')
                ->get()
            : collect();

        $paired    = $rows->whereNotNull('lecturer_id');
        $evaluated = $paired->where('has_evaluated', 1)->count();

        return view('livewire.admin.student.student-show', [
            'session'        => $session,
            'rows'           => $rows,
            'courseCount'    => $rows->pluck('course_id')->unique()->count(),
            'pairedCount'    => $paired->count(),
            'evaluatedCount' => $evaluated,
            'pendingCount'   => $paired->count() - $evaluated,
            'unchosenCount'  => $rows->whereNull('lecturer_id')->count(),
        ]);
    }
}
