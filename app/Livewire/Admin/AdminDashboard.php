<?php

namespace App\Livewire\Admin;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use App\Support\DepartmentTagging;

#[Title('Admin | Dashboard')]
class AdminDashboard extends Component
{
    /** Faculty response-rate thresholds, in percent. */
    public int $targetGood = 70;
    public int $targetFair = 50;

    public string $userName = '';
    public Collection $sessions;
    public array $activation = [];
    public array $inventory = [];
    public array $tagging = [];

    public function mount(): void
    {
        $this->userName = Auth::user()->name ?? '';

        $this->sessions   = $this->activeSessions();
        $this->activation = $this->activationStats();
        $this->inventory  = $this->inventoryCounts();
        $this->tagging    = $this->taggingStats();
    }

    /** Department tagging health — drives the "untagged lecturers" card. */
    private function taggingStats(): array
    {
        $activeIds = $this->sessions->pluck('academic_sessions_id');

        return [
            'untagged_teaching' => DepartmentTagging::untaggedTeachingCount($activeIds),
            'departments_no_hod' => DB::table('departments')->whereNull('head_lecturer_id')->count(),
        ];
    }

    private function activeSessions(): Collection
    {
        $sessions = DB::table('academic_sessions as s')
            ->leftJoin('programme_types as pt', 'pt.id', '=', 's.programme_type_id')
            ->where('s.status', 'Y')
            ->select('s.*', 'pt.name as programme_type')
            ->orderByRaw('s.programme_type_id IS NULL, s.programme_type_id')
            ->orderBy('s.academic_sessions_id')
            ->get();

        if ($sessions->isEmpty()) {
            return $sessions;
        }

        $ids      = $sessions->pluck('academic_sessions_id')->all();
        $coverage = $this->lecturerCoverage($ids);
        $faculty  = $this->facultyResponseRates($ids);
        $today    = now()->startOfDay();

        return $sessions->map(function ($s) use ($coverage, $faculty, $today) {
            $id = $s->academic_sessions_id;

            // Deactivation deadline runs off the session period.
            $end = $s->end_date ? Carbon::parse($s->end_date)->startOfDay() : null;
            $s->days_left = $end ? (int) $today->diffInDays($end, false) : null;

            // Teaching weeks run off the lecture period (also used by the lecturer dashboard).
            $lecStart = $s->pdp_start_date ? Carbon::parse($s->pdp_start_date )->startOfDay() : null;
            $lecEnd   = $s->pdp_end_date    ? Carbon::parse($s->pdp_end_date )->startOfDay()   : null;

            $s->total_weeks = ($lecStart && $lecEnd && $lecEnd->gt($lecStart))
                ? (int) ceil($lecStart->diffInDays($lecEnd) / 7)
                : null;

            $s->current_week = ($lecStart && $today->gte($lecStart))
                ? (int) floor($lecStart->diffInDays($today) / 7) + 1
                : 0;

            $s->state = match (true) {
                $s->days_left === null => 'unknown',
                $s->days_left < 0      => 'overdue',
                $s->days_left <= 14    => 'closing',
                default                => 'open',
            };

            $s->lecturers_evaluated = $coverage[$id]['evaluated'] ?? 0;
            $s->lecturers_assigned  = $coverage[$id]['assigned']  ?? 0;

            $rows = $faculty->get($id, collect());
            $s->faculty_rates = $rows;
            $s->expected      = (int) $rows->sum('expected');
            $s->completed     = (int) $rows->sum('completed');
            $s->response_rate = $s->expected > 0
                ? round($s->completed / $s->expected * 100, 1)
                : null;

            return $s;
        });
    }

    private function lecturerCoverage(array $ids): array
    {
        $assigned = DB::table('student_lecturer_assignments')
            ->whereIn('academic_sessions_id', $ids)
            ->groupBy('academic_sessions_id')
            ->pluck(DB::raw('COUNT(DISTINCT lecturer_id)'), 'academic_sessions_id');

        $evaluated = DB::table('evaluation')
            ->whereIn('academic_sessions_id', $ids)
            ->groupBy('academic_sessions_id')
            ->pluck(DB::raw('COUNT(DISTINCT lecturer_id)'), 'academic_sessions_id');

        $out = [];

        foreach ($ids as $id) {
            $out[$id] = [
                'assigned'  => (int) ($assigned[$id]  ?? 0),
                'evaluated' => (int) ($evaluated[$id] ?? 0),
            ];
        }

        return $out;
    }

    private function facultyResponseRates(array $ids): Collection
    {
        // v2: faculty now resolved via lecturers.faculty_id (was via departments,
        // which silently dropped every lecturer without a department).
        // v3: cached as plain arrays, never objects. Laravel 13's cache config
        // refuses to turn cached text back into objects (serializable_classes),
        // so an object here would come back broken. The new key also skips any
        // old v2 entry still holding objects.
        $key = 'dashboard.faculty_rates.v3.' . implode('-', $ids);

        $rows = Cache::remember($key, now()->addMinutes(10), function () use ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));

            $rows = DB::select("
            SELECT
                sla.academic_sessions_id,
                f.faculty_id,
                f.faculty_name,
                COUNT(*)            AS expected,
                COUNT(e.student_id) AS completed
            FROM student_lecturer_assignments sla
            JOIN courses     c ON c.course_id     = sla.course_id
            JOIN lecturers   l ON l.lecturer_id   = sla.lecturer_id
            JOIN faculty     f ON f.faculty_id    = l.faculty_id
            LEFT JOIN (
                SELECT DISTINCT student_id, course_id, lecturer_id, academic_sessions_id
                FROM evaluation
                WHERE academic_sessions_id IN ($in)
            ) e ON e.student_id           = sla.student_id
            AND e.course_id            = sla.course_id
            AND e.lecturer_id          = sla.lecturer_id
            AND e.academic_sessions_id = sla.academic_sessions_id
            WHERE sla.academic_sessions_id IN ($in)
            AND UPPER(c.course_code) NOT LIKE 'J%'
            GROUP BY sla.academic_sessions_id, f.faculty_id, f.faculty_name
        ", array_merge($ids, $ids));

            return array_map(fn ($r) => (array) $r, $rows);
        });

        // Back to objects here, so the rest of the page ($row->faculty_name,
        // $row->rate, ...) is unchanged.
        return collect($rows)
            ->map(function (array $r) {
                $r = (object) $r;
                $r->rate = $r->expected > 0
                    ? round($r->completed / $r->expected * 100, 1) : 0;
                return $r;
            })
            ->sortByDesc('rate')
            ->groupBy('academic_sessions_id');
    }

    private function activationStats(): array
    {
        $shape = fn ($row) => [
            'total'     => (int) $row->total,
            'activated' => (int) $row->activated,
            'rate'      => $row->total > 0
                ? (int) round($row->activated / $row->total * 100)
                : 0,
        ];

        $sql = "COUNT(*) as total, SUM(u.password IS NOT NULL AND u.password <> '') as activated";

        return [
            'lecturers' => $shape(
                DB::table('lecturers as l')
                    ->join('users as u', 'u.id', '=', 'l.users_id')
                    ->selectRaw($sql)->first()
            ),
            'students' => $shape(
                DB::table('student as s')
                    ->join('users as u', 'u.id', '=', 's.users_id')
                    ->selectRaw($sql)->first()
            ),
        ];
    }

    private function inventoryCounts(): array
    {
        return [
            ['label' => 'Students',   'value' => DB::table('student')->count(),    'href' => route('admin.student.list')],
            ['label' => 'Lecturers',  'value' => DB::table('lecturers')->count(),  'href' => route('admin.lecturer.list')],
            ['label' => 'Programmes', 'value' => DB::table('programmes')->count(), 'href' => route('admin.programme.list')],
            ['label' => 'Courses',    'value' => DB::table('courses')->count(),    'href' => route('admin.courses.list')],
        ];
    }

    public function render()
    {
        return view('livewire.admin.admin-dashboard');
    }
}
