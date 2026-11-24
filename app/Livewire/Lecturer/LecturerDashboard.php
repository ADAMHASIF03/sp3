<?php

namespace App\Livewire\Lecturer;

use App\Models\Department;
use App\Models\Lecturer;
use App\Support\DepartmentReportQuery;
use App\Support\EvaluationScoring;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Flux\Flux;

/**
 * Lecturer dashboard.
 *
 * One block per ACTIVE session the lecturer teaches in, driven by the
 * evaluation phase (not by dates — admin opens and closes evaluation by hand):
 *
 *   pending  evaluation_open = N, no evaluations yet  → check your course list
 *   open     evaluation_open = Y                      → live scores + responses so far
 *   closed   evaluation_open = N, evaluations exist   → final scores
 *
 * No response-rate target: stakeholders set none, so response numbers are
 * shown as plain counts. The only thresholds are privacy rules (below).
 *
 * The page polls every 60 s (see the view), so when admin opens or closes
 * evaluation, or new responses arrive, the banner and numbers update.
 *
 * Security: nothing here reads a client-writable property to decide WHOSE data
 * to show or WHAT to reveal. The lecturer comes from auth() on every request;
 * the thresholds are class constants. (They used to be public properties, so
 * the browser could lower the 5-respondent minimum and un-withhold scores.)
 */
#[Title('Lecturer | Dashboard')]
class LecturerDashboard extends Component
{
    /** Below this many respondents a course score is withheld (student anonymity). */
    public const MIN_RESPONDENTS = 5;

    /** Department average only when built from at least this many lecturers (colleague privacy). */
    public const MIN_DEPT_LECTURERS = 3;

    /** Department average cache lifetime; matches the 60 s poll. */
    public const DEPT_CACHE_SECONDS = 60;

    /** "My department" form. Client-writable — validated against the lecturer's own faculty on save. */
    public $departmentId = '';

    public function mount(): void
    {
        $this->departmentId = $this->lecturer()->department_id ?? '';
    }

    /** Always re-read from the logged-in user — never from a property. */
    private function lecturer(): Lecturer
    {
        $lecturer = Auth::user()?->lecturer;

        abort_unless($lecturer, 403, 'Lecturer profile not found.');

        return $lecturer;
    }

    /* ---------- My department ---------- */

    public function saveDepartment()
    {
        $lecturer = $this->lecturer();

        if ($reason = $lecturer->departmentChangeBlockedReason()) {
            Flux::toast(variant: 'danger', text: $reason);
            return;
        }

        $this->validate([
            'departmentId' => [
                'required',
                'integer',
                // Only departments inside the lecturer's own faculty.
                Rule::exists('departments', 'department_id')->where('faculty_id', $lecturer->faculty_id),
            ],
        ], [
            'departmentId.required' => 'Sila pilih jabatan anda.',
            'departmentId.exists'   => 'Jabatan yang dipilih tidak sah untuk fakulti anda.',
        ]);

        if ((int) $lecturer->department_id === (int) $this->departmentId) {
            Flux::toast(text: 'Tiada perubahan.');
            return;
        }

        $isFirstTime = blank($lecturer->department_id);

        $lecturer->department_id        = (int) $this->departmentId;
        $lecturer->department_tagged_by = 'self';
        $lecturer->department_tagged_at = now();
        $lecturer->save();

        logger()->info('Lecturer department tagged', [
            'lecturer_id'   => $lecturer->lecturer_id,
            'department_id' => $lecturer->department_id,
            'first_time'    => $isFirstTime,
        ]);

        Flux::toast(variant: 'success', text: $isFirstTime ? 'Jabatan disimpan. Terima kasih!' : 'Jabatan dikemas kini.');
    }

    /* ---------- Sessions ---------- */

    /** Active sessions this lecturer teaches in, each with phase, courses and summaries. */
    private function activeSessions(Lecturer $lecturer): Collection
    {
        // Sessions where the lecturer is in the pool OR has been chosen. In a
        // student-selection session they may be in the pool with no students
        // yet — the block then explains that (see the view) instead of
        // the session silently missing.
        $sessions = DB::table('academic_sessions as s')
            ->leftJoin('programme_types as pt', 'pt.id', '=', 's.programme_type_id')
            ->where('s.status', 'Y')
            ->where(fn ($q) => $q
                ->whereIn('s.academic_sessions_id', DB::table('teaching_assignments')->where('lecturer_id', $lecturer->lecturer_id)->select('academic_sessions_id'))
                ->orWhereIn('s.academic_sessions_id', DB::table('student_lecturer_assignments')->where('lecturer_id', $lecturer->lecturer_id)->select('academic_sessions_id')))
            ->select('s.academic_sessions_id', 's.term', 's.academic_year', 's.session_code', 's.evaluation_open', 's.student_selection', 'pt.name as programme_type')
            ->distinct()
            ->orderBy('s.academic_sessions_id')
            ->get();

        if ($sessions->isEmpty()) {
            return $sessions;
        }

        $ids     = $sessions->pluck('academic_sessions_id')->all();
        $courses = $this->courseRates($lecturer->lecturer_id, $ids);

        // Sessions where evaluation has already run (any student, any lecturer):
        // tells "closed" apart from "not opened yet" without dates.
        $hasEvaluations = DB::table('evaluation')
            ->whereIn('academic_sessions_id', $ids)
            ->distinct()
            ->pluck('academic_sessions_id')
            ->flip();

        $department = $lecturer->department;

        return $sessions->map(function ($s) use ($courses, $hasEvaluations, $department) {
            $id = $s->academic_sessions_id;

            $s->phase = match (true) {
                $s->evaluation_open === 'Y'      => 'open',
                $hasEvaluations->has($id)        => 'closed',
                default                          => 'pending',
            };

            $rows = $courses->get($id, collect());

            $s->courses      = $rows;
            $s->course_count = $rows->count();
            $s->students     = (int) $rows->sum('students');
            $s->expected     = (int) $rows->sum('expected');
            $s->completed    = (int) $rows->sum('completed');
            $s->response_rate = $s->expected > 0 ? round($s->completed / $s->expected * 100, 1) : null;

            // My average: only courses whose score is shown (≥ MIN_RESPONDENTS).
            $shown = $rows->filter(fn ($r) => $r->show_score);
            $s->my_average     = $shown->isEmpty() ? null : round((float) $shown->avg('normalized'), 2);
            $s->courses_scored = $shown->count();

            $s->department = $department ? $this->departmentAverage($department, $id) : null;

            // My average minus the department's, when both are shown.
            $s->vs_department = $s->my_average !== null && $s->department && $s->department['visible']
                ? round($s->my_average - $s->department['average'], 2)
                : null;

            return $s;
        });
    }

    /**
     * Per course: paired students (expected), students who evaluated
     * (completed), and the average score. Only this lecturer's own pairings.
     */
    private function courseRates(int $lecturerId, array $ids): Collection
    {
        $in = implode(',', array_fill(0, count($ids), '?'));

        $rows = DB::select("
            SELECT
                sla.academic_sessions_id,
                c.course_id,
                c.course_code,
                c.course_name,
                COUNT(*)                        AS expected,
                COUNT(DISTINCT sla.student_id)  AS students,
                COUNT(e.student_id)             AS completed,
                AVG(sc.avg_score)               AS avg_score
            FROM student_lecturer_assignments sla
            JOIN courses c
                ON c.course_id = sla.course_id
            LEFT JOIN (
                SELECT DISTINCT student_id, course_id, lecturer_id, academic_sessions_id
                FROM evaluation
                WHERE lecturer_id = ? AND academic_sessions_id IN ($in)
            ) e ON e.student_id           = sla.student_id
            AND e.course_id            = sla.course_id
            AND e.lecturer_id          = sla.lecturer_id
            AND e.academic_sessions_id = sla.academic_sessions_id
            LEFT JOIN (
                SELECT course_id, academic_sessions_id, student_id, AVG(score) AS avg_score
                FROM evaluation
                WHERE lecturer_id = ? AND academic_sessions_id IN ($in)
                GROUP BY course_id, academic_sessions_id, student_id
            ) sc ON sc.student_id           = sla.student_id
                AND sc.course_id            = sla.course_id
                AND sc.academic_sessions_id = sla.academic_sessions_id
            WHERE sla.lecturer_id = ?
            AND sla.academic_sessions_id IN ($in)
            AND UPPER(c.course_code) NOT LIKE 'J%'
            GROUP BY sla.academic_sessions_id, c.course_id, c.course_code, c.course_name
            ORDER BY c.course_code
        ", array_merge(
            [$lecturerId], $ids,
            [$lecturerId], $ids,
            [$lecturerId], $ids
        ));

        return collect($rows)
            ->map(function ($r) {
                $r->expected   = (int) $r->expected;
                $r->completed  = (int) $r->completed;
                $r->rate       = $r->expected > 0 ? round($r->completed / $r->expected * 100, 1) : 0;
                $r->normalized = $r->avg_score !== null ? EvaluationScoring::normalize((float) $r->avg_score) : null;
                $r->show_score = $r->completed >= self::MIN_RESPONDENTS && $r->normalized !== null;

                return $r;
            })
            ->groupBy('academic_sessions_id');
    }

    /**
     * The same number the KJ sees on Laporan Jabatan for this session
     * (DepartmentReportQuery::summary over the same rows). Cached briefly so a
     * room full of lecturers polling does not re-run it every minute each.
     */
    private function departmentAverage(Department $department, int $sessionId): array
    {
        $summary = Cache::remember(
            "sp3:dept-avg:{$department->department_id}:{$sessionId}",
            self::DEPT_CACHE_SECONDS,
            fn () => DepartmentReportQuery::summary(DepartmentReportQuery::rows($department, $sessionId)->get()),
        );

        return $summary + [
            'name'    => $department->name,
            'visible' => $summary['average'] !== null && $summary['lecturers_scored'] >= self::MIN_DEPT_LECTURERS,
        ];
    }

    public function render()
    {
        $lecturer = $this->lecturer()->loadMissing(['faculty', 'department', 'user']);

        return view('livewire.lecturer.lecturer-dashboard', [
            'me'                => $lecturer,
            'lecturerName'      => $lecturer->user?->name ?? '',
            'sessions'          => $this->activeSessions($lecturer),
            'departments'       => filled($lecturer->faculty_id)
                ? $lecturer->selectableDepartments()->get(['department_id', 'code', 'name'])
                : collect(),
            'departmentBlocked' => $lecturer->departmentChangeBlockedReason(),
            'needsDepartment'   => filled($lecturer->faculty_id) && blank($lecturer->department_id),
            'minRespondents'    => self::MIN_RESPONDENTS,
            'minDeptLecturers'  => self::MIN_DEPT_LECTURERS,
        ]);
    }
}
