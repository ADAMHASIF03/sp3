<?php

namespace App\Livewire\Admin\ReportedCourse;

use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin → Reported courses (audit F2, option B).
 *
 * Students choose their own lecturers, and CLiC does not say who teaches which
 * group, so a lecturer can be listed on a course they do not teach. They report
 * it from their dashboard ("Not my course", LecturerDashboard); it lands here.
 *
 *   Remove: the lecturer is taken off the course for that session. Their
 *           teaching row, every student's choice of them for it and every
 *           evaluation of them for it are DELETED, in one transaction. Each
 *           removed choice is written to student_lecturer_assignment_logs.
 *           The students can then choose their real lecturer while evaluation
 *           is open. Cannot be undone.
 *   Keep:   the report is cleared. Nothing else changes.
 *
 * Only reported rows with source 'student' are ever listed or touched.
 * A short list, so a plain Flux table (no PowerGrid). Tested in
 * WrongCourseReportTest.
 */
#[Title('Admin | Reported Courses')]
class ReportedCourseList extends Component
{
    /** The row the Remove modal is open for. Set by the server only. */
    #[Locked]
    public ?int $selectedId = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function confirmRemove(int $id): void
    {
        $this->authorizeAdmin();
        $this->reportedRow($id);

        $this->selectedId = $id;
        $this->modal('remove-course')->show();
    }

    public function removeSelected(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->selectedId, 404);

        $adminId = auth()->id();

        $counts = DB::transaction(function () use ($adminId) {
            $row = DB::table('teaching_assignments')
                ->where('id', $this->selectedId)
                ->whereNotNull('reported_at')
                ->where('source', 'student')
                ->lockForUpdate()
                ->first();

            abort_unless($row, 404);

            $key = [
                'lecturer_id' => $row->lecturer_id,
                'course_id' => $row->course_id,
                'academic_sessions_id' => $row->academic_sessions_id,
            ];

            $students = DB::table('student_lecturer_assignments')->where($key)->pluck('student_id');

            $evaluations = DB::table('evaluation')->where($key)->delete();
            DB::table('student_lecturer_assignments')->where($key)->delete();
            DB::table('teaching_assignments')->where('id', $row->id)->delete();

            // Same audit trail as a student or the CLiC fetch removing a choice.
            DB::table('student_lecturer_assignment_logs')->insert($students->map(fn ($studentId) => $key + [
                'student_id' => $studentId,
                'action' => 'remove',
                'users_id' => $adminId,
                'reason' => 'admin: lecturer reported not teaching',
                'created_at' => now(),
            ])->all());

            return $key + ['students' => $students->count(), 'evaluation_rows' => $evaluations];
        });

        logger()->info('Reported course removed from lecturer', $counts + ['by_user_id' => $adminId]);

        $this->reset('selectedId');
        $this->modal('remove-course')->close();

        Flux::toast(
            variant: 'success',
            text: "Removed. {$counts['students']} student choice(s) and their evaluations were deleted.",
        );
    }

    /** The lecturer does teach it after all: clear the report, change nothing else. */
    public function keep(int $id): void
    {
        $this->authorizeAdmin();
        $row = $this->reportedRow($id);

        DB::table('teaching_assignments')->where('id', $row->id)->update([
            'reported_at' => null,
            'reported_by_user_id' => null,
        ]);

        logger()->info('Reported course kept for lecturer', [
            'teaching_assignment_id' => $row->id,
            'by_user_id' => auth()->id(),
        ]);

        Flux::toast(text: 'Kept. The report is cleared.');
    }

    /** A reported, student-added teaching row, or 404. */
    private function reportedRow(int $id): object
    {
        $row = DB::table('teaching_assignments')
            ->where('id', $id)
            ->whereNotNull('reported_at')
            ->where('source', 'student')
            ->first(['id']);

        abort_unless($row, 404);

        return $row;
    }

    /** Every reported row with its counts, in one query. */
    private function reports(): Collection
    {
        $students = DB::table('student_lecturer_assignments as sla')
            ->selectRaw('COUNT(DISTINCT sla.student_id)')
            ->whereColumn('sla.lecturer_id', 'ta.lecturer_id')
            ->whereColumn('sla.course_id', 'ta.course_id')
            ->whereColumn('sla.academic_sessions_id', 'ta.academic_sessions_id');

        $responses = DB::table('evaluation as e')
            ->selectRaw('COUNT(DISTINCT e.student_id)')
            ->whereColumn('e.lecturer_id', 'ta.lecturer_id')
            ->whereColumn('e.course_id', 'ta.course_id')
            ->whereColumn('e.academic_sessions_id', 'ta.academic_sessions_id');

        return DB::table('teaching_assignments as ta')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'ta.lecturer_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.users_id')
            ->join('courses as c', 'c.course_id', '=', 'ta.course_id')
            ->join('academic_sessions as s', 's.academic_sessions_id', '=', 'ta.academic_sessions_id')
            ->whereNotNull('ta.reported_at')
            ->where('ta.source', 'student')
            ->select([
                'ta.id', 'ta.lecturer_id', 'ta.reported_at',
                'u.name as lecturer_name', 'l.staff_number',
                'c.course_code', 'c.course_name',
                's.academic_year', 's.term', 's.evaluation_open',
            ])
            ->selectSub($students, 'students')
            ->selectSub($responses, 'responses')
            ->orderBy('ta.reported_at')
            ->get();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render()
    {
        $reports = $this->reports();

        return view('livewire.admin.reported-course.reported-course-list', [
            'reports' => $reports,
            'selected' => $this->selectedId ? $reports->firstWhere('id', $this->selectedId) : null,
        ]);
    }
}
