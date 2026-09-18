<?php

namespace App\Livewire\Lecturer;

use App\Models\Lecturer;
use App\Support\EvaluationScoring;
use Illuminate\Validation\Rule;
use Masmerise\Toaster\Toaster;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Lecturer | Dashboard')]
class LecturerDashboard extends Component
{
    public string $lecturerName = '';
    public ?int $lecturerId = null;
    public Collection $sessions;

    public int $targetGood = 70;
    public int $targetFair = 50;

    /** Below this many respondents, scores are withheld. */
    public int $minRespondents = 5;

    /** "My department" card. Client-writable — validated against the lecturer's own faculty on save. */
    public $departmentId = '';

    public function mount(): void
    {
        $lecturer = DB::table('lecturers')
            ->join('users', 'users.id', '=', 'lecturers.users_id')
            ->where('lecturers.users_id', Auth::id())
            ->select('lecturers.lecturer_id', 'users.name')
            ->first();

        if (! $lecturer) {
            abort(403, 'Lecturer profile not found.');
        }

        $this->lecturerId   = $lecturer->lecturer_id;
        $this->lecturerName = $lecturer->name;
        $this->sessions     = $this->activeSessions();
        $this->departmentId = $this->lecturerModel()->department_id ?? '';
    }

    /* ---------- My department ---------- */

    /** Always re-read from the logged-in user — never trust $lecturerId from the client. */
    private function lecturerModel(): Lecturer
    {
        $lecturer = Auth::user()?->lecturer;

        abort_unless($lecturer, 403, 'Lecturer profile not found.');

        return $lecturer;
    }

    public function saveDepartment()
    {
        $lecturer = $this->lecturerModel();

        if ($reason = $lecturer->departmentChangeBlockedReason()) {
            Toaster::error($reason);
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
            Toaster::info('Tiada perubahan.');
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

        Toaster::success($isFirstTime ? 'Jabatan disimpan. Terima kasih!' : 'Jabatan dikemas kini.');
    }

    private function activeSessions(): Collection
    {
        $sessions = DB::table('academic_sessions as s')
            ->join('teaching_assignments as ta', 'ta.academic_sessions_id', '=', 's.academic_sessions_id')
            ->leftJoin('programme_types as pt', 'pt.id', '=', 's.programme_type_id')
            ->where('ta.lecturer_id', $this->lecturerId)
            ->where('s.status', 'Y')
            ->select('s.*', 'pt.name as programme_type')
            ->distinct()
            ->orderByRaw('s.programme_type_id IS NULL, s.programme_type_id')
            ->orderBy('s.academic_sessions_id')
            ->get();

        if ($sessions->isEmpty()) {
            return $sessions;
        }

        $ids     = $sessions->pluck('academic_sessions_id')->all();
        $courses = $this->courseRates($ids);
        $today   = now()->startOfDay();

        return $sessions->map(function ($s) use ($courses, $today) {
            $id = $s->academic_sessions_id;

            $end = $s->end_date ? Carbon::parse($s->end_date)->startOfDay() : null;
            $s->days_left = $end ? (int) $today->diffInDays($end, false) : null;

            $lecStart = $s->pdp_start_date ? Carbon::parse($s->pdp_start_date)->startOfDay() : null;
            $lecEnd   = $s->pdp_end_date   ? Carbon::parse($s->pdp_end_date)->startOfDay()   : null;

            $s->total_weeks = ($lecStart && $lecEnd && $lecEnd->gt($lecStart))
                ? (int) ceil($lecStart->diffInDays($lecEnd) / 7) : null;
            $s->current_week = ($lecStart && $today->gte($lecStart))
                ? (int) floor($lecStart->diffInDays($today) / 7) + 1 : 0;

            $s->state = match (true) {
                $s->days_left === null => 'unknown',
                $s->days_left < 0      => 'overdue',
                $s->days_left <= 14    => 'closing',
                default                => 'open',
            };

            $rows = $courses->get($id, collect());
            $s->courses       = $rows;
            $s->course_count  = $rows->count();
            $s->expected      = (int) $rows->sum('expected');
            $s->completed     = (int) $rows->sum('completed');
            $s->students      = (int) $rows->sum('students');
            $s->response_rate = $s->expected > 0
                ? round($s->completed / $s->expected * 100, 1) : null;

            return $s;
        });
    }

    private function courseRates(array $ids): Collection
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
            [$this->lecturerId], $ids,
            [$this->lecturerId], $ids,
            [$this->lecturerId], $ids
        ));

        return collect($rows)
            ->map(function ($r) {
                $r->rate = $r->expected > 0
                    ? round($r->completed / $r->expected * 100, 1) : 0;
                $r->normalized = $r->avg_score !== null
                    ? EvaluationScoring::normalize((float) $r->avg_score) : null;
                return $r;
            })
            ->groupBy('academic_sessions_id');
    }

    public function render()
    {
        $lecturer = $this->lecturerModel()->loadMissing(['faculty', 'department']);

        return view('livewire.lecturer.lecturer-dashboard', [
            'me'                  => $lecturer,
            'departments'         => filled($lecturer->faculty_id)
                ? $lecturer->selectableDepartments()->get(['department_id', 'code', 'name'])
                : collect(),
            'departmentBlocked'   => $lecturer->departmentChangeBlockedReason(),
            'needsDepartment'     => filled($lecturer->faculty_id) && blank($lecturer->department_id),
        ]);
    }
}
