<?php

namespace App\Support\Ecampus;

use App\Support\Clic\SectionReport;
use App\Support\MatricNumber;
use Illuminate\Support\Facades\DB;

/**
 * e-Campus student CSV (week 11) → the same plan the CLiC fetch builds for
 * "Apply students & enrolment", so StudentEnrolmentWriter writes both the
 * same way. Read-only: nothing in SP3 changes here.
 *
 *   matric_no, full_name, email, programme_code, course_code   one row per student per course
 *   status, session_code                                       optional
 *
 * The session is picked on the page. Each student's enrolments go under the
 * row of that session for their programme's type (1271 / DD-FT, 1271 / DD-PT).
 *
 * Rules that differ from the CLiC fetch, because a CSV is a partial list:
 *  - Only students in the file are touched. Nobody is signed out and no
 *    switched-off account is switched back on.
 *  - A dropped course (in SP3, not in the file) is removed only for a student
 *    whose rows are all valid, and never once it has an evaluation.
 *  - A session row is switched to student lecturer choice only while it has
 *    no enrolments; a row that already holds pre-assigned pairings is left
 *    alone and its students are skipped.
 */
final class StudentCsvPreview
{
    public const REQUIRED = ['matric_no', 'full_name', 'programme_code', 'course_code'];

    public const OPTIONAL = ['email', 'status', 'session_code'];

    /** @var array<string, list<array<string, mixed>>> */
    private array $plan = [];

    /** @param list<string> $activeStatuses used only when the file has a status column */
    public function __construct(private readonly array $activeStatuses)
    {
    }

    public static function fromConfig(): self
    {
        return new self(array_values(config('evaluation.ecampus_active_statuses', [])));
    }

    /**
     * @return array{sections: array<string, array<string, mixed>>, plan: array<string, list<array<string, mixed>>>}
     *
     * @throws CsvFileError for a problem with the whole file (nothing is previewed)
     */
    public function preview(string $path, string $sessionCode): array
    {
        $this->plan = [
            'student' => [], 'deactivate' => [], 'reactivate' => [],
            'enrol_add' => [], 'enrol_remove' => [], 'selection_on' => [],
        ];

        $csv  = CsvRows::read($path, self::REQUIRED, self::OPTIONAL);
        $code = self::code($sessionCode);

        SessionCheck::assertRowsMatch($csv['rows'], $code);

        $rows = $this->sessionRows($code);

        $studentReport   = new SectionReport('Student');
        $enrolmentReport = new SectionReport('Enrolment');
        $sessionReport   = new SectionReport('Session row');

        [$groups, $brokenRows] = $this->group($csv['rows'], $studentReport);

        $programmes = DB::table('programmes as p')
            ->leftJoin('programme_types as t', 't.id', '=', 'p.programme_type_id')
            ->get(['p.programme_code', 't.code as type_code'])
            ->mapWithKeys(fn ($p) => [self::code($p->programme_code) => $p->type_code !== null ? self::code($p->type_code) : null])
            ->all();

        $courses = DB::table('courses')->pluck('course_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true])->all();

        $sp3 = $this->sp3Students(array_keys($groups));

        $emails      = new EmailClaims();
        $hasStatus   = isset($csv['columns']['status']);
        $active      = array_fill_keys(array_map(self::code(...), $this->activeStatuses), true);
        $included    = [];   // matric => ['type' => ..., 'courses' => [code => true], 'broken' => bool]
        $typesInUse  = [];

        foreach ($groups as $matric => $g) {
            if ($g['conflict'] !== null) {
                $studentReport->skipped($matric, 'Different details on different rows', $g['conflict']);
                continue;
            }

            $programme = self::code($g['programme']);
            $status    = self::code($g['status']);

            if ($hasStatus && ! isset($active[$status])) {
                $studentReport->skipped($matric, $status === '' ? 'No status' : "Not studying ({$status})", $programme);
                continue;
            }

            if (! array_key_exists($programme, $programmes)) {
                $studentReport->skipped($matric, 'Programme not in SP3', "{$programme} — add it in step 3, then upload again");
                continue;
            }

            $type = $programmes[$programme];
            $row  = $type !== null ? ($rows[$type] ?? null) : null;

            if ($row === null) {
                $studentReport->skipped($matric, 'No session row for this programme type', "{$code} / " . ($type ?? '?') . ' — add it in step 6, then upload again');
                continue;
            }

            if ($row['blocked']) {
                $studentReport->skipped($matric, 'Session row uses pre-assigned lecturers', "{$code} / {$type} is an older session; students there cannot choose lecturers");
                continue;
            }

            $typesInUse[$type] = true;
            $existing          = $sp3[$matric] ?? null;
            $email             = $emails->usable($studentReport, $matric, $g['email'], $existing?->users_id !== null ? (int) $existing->users_id : null);

            if ($existing === null && $email === null) {
                $studentReport->flagged($matric, 'No email — cannot sign in yet', 'add the email to the file and upload again');
            }

            if ($existing !== null && $existing->deactivated_at !== null) {
                $studentReport->flagged($matric, 'Account is switched off', 'enrolled, but cannot sign in until an admin switches it back on');
            }

            $fields  = ['name' => $g['name'], 'email' => $email, 'programme_code' => $programme];
            $planRow = ['matric' => $matric, 'name' => $g['name'], 'email' => $email, 'programme_code' => $programme];

            if ($existing === null) {
                $studentReport->added($matric, $fields + ['session' => "{$code} / {$type}"]);
                $this->plan['student'][] = $planRow;
            } else {
                $old = ['name' => $existing->name, 'email' => $existing->email, 'programme_code' => self::code($existing->programme_code)];

                // A blank / unusable email never wipes the one SP3 has.
                if ($email === null) {
                    unset($fields['email'], $old['email']);
                }

                $diff = SectionReport::diff($old, $fields);

                if ($diff === []) {
                    $studentReport->unchanged();
                } else {
                    $studentReport->updated($matric, $diff);
                    $this->plan['student'][] = $planRow;
                }
            }

            $included[$matric] = ['type' => $type, 'courses' => [], 'broken' => isset($brokenRows[$matric])];

            foreach ($g['courses'] as $course) {
                if (! isset($courses[$course])) {
                    $enrolmentReport->skipped("{$matric} / {$course}", 'Course not in SP3', 'add it in step 4, then upload again');
                    $included[$matric]['broken'] = true;
                    continue;
                }

                $included[$matric]['courses'][$course] = true;
            }
        }

        $this->enrolments($enrolmentReport, $included, $code, $rows);
        $this->sessions($sessionReport, $typesInUse, $rows, $code);

        $studentReport->note('Only the students in this file are touched. Nobody is signed out by this import. New students get an account with no password: their first sign-in sends a code to their email.');

        return [
            'sections' => [
                'student'   => $studentReport->toArray(),
                'enrolment' => $enrolmentReport->toArray(),
                'session'   => $sessionReport->toArray(),
            ],
            'plan' => $this->plan,
        ];
    }

    // ------------------------------------------------------------------

    /**
     * Rows grouped by matric. Row-level problems are reported here; a
     * student with any such row keeps all their enrolments (no removals).
     *
     * @param  list<array{line: int, data: array<string, ?string>}> $rows
     * @return array{0: array<string, array{name: ?string, email: ?string, programme: ?string, status: ?string, courses: list<string>, conflict: ?string, first: int}>, 1: array<string, true>}
     */
    private function group(array $rows, SectionReport $report): array
    {
        $groups = [];
        $broken = [];

        foreach ($rows as $r) {
            $d      = $r['data'];
            $matric = MatricNumber::normalize($d['matric_no'] ?? null);

            if ($matric === '') {
                $report->skipped("row {$r['line']}", 'Missing matric_no', (string) ($d['full_name'] ?? ''));
                continue;
            }

            foreach (['full_name', 'programme_code', 'course_code'] as $column) {
                if (($d[$column] ?? null) === null) {
                    $report->skipped("{$matric} (row {$r['line']})", "Missing {$column}");
                    $broken[$matric] = true;
                    continue 2;
                }
            }

            $details = [
                'name'      => preg_replace('/\s+/', ' ', (string) $d['full_name']),
                'email'     => strtolower((string) ($d['email'] ?? '')),
                'programme' => self::code($d['programme_code']),
                'status'    => self::code($d['status'] ?? null),
            ];

            if (! isset($groups[$matric])) {
                $groups[$matric] = [
                    'name' => $details['name'], 'email' => $details['email'] === '' ? null : $details['email'],
                    'programme' => $details['programme'], 'status' => $details['status'],
                    'courses' => [], 'conflict' => null, 'first' => $r['line'], 'details' => $details,
                ];
            } elseif ($groups[$matric]['conflict'] === null && $groups[$matric]['details'] !== $details) {
                $field = array_key_first(array_diff_assoc($details, $groups[$matric]['details']));
                $groups[$matric]['conflict'] = "{$field} differs between row {$groups[$matric]['first']} and row {$r['line']}";
            }

            $course = self::code($d['course_code']);

            if (! in_array($course, $groups[$matric]['courses'], true)) {
                $groups[$matric]['courses'][] = $course;
            }
        }

        return [$groups, $broken];
    }

    /**
     * The SP3 rows of this session code, one per programme type, and whether
     * each can take e-Campus students.
     *
     * @return array<string, array{id: int, active: bool, selection: bool, blocked: bool, switch_on: bool}>
     */
    private function sessionRows(string $code): array
    {
        $rows = DB::table('academic_sessions as a')
            ->join('programme_types as t', 't.id', '=', 'a.programme_type_id')
            ->where('a.session_code', $code)
            ->get(['a.academic_sessions_id', 'a.status', 'a.student_selection', 't.code']);

        if ($rows->isEmpty()) {
            throw new CsvFileError("Session {$code} is not in SP3.");
        }

        $withEnrolments = DB::table('subject_enrollment')
            ->whereIn('academic_sessions_id', $rows->pluck('academic_sessions_id'))
            ->distinct()
            ->pluck('academic_sessions_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();

        $out = [];

        foreach ($rows as $r) {
            $selection = (bool) $r->student_selection;
            $hasRows   = isset($withEnrolments[(int) $r->academic_sessions_id]);

            $out[self::code($r->code)] = [
                'id'        => (int) $r->academic_sessions_id,
                'active'    => $r->status === 'Y',
                'selection' => $selection,
                'blocked'   => ! $selection && $hasRows,
                'switch_on' => ! $selection && ! $hasRows,
            ];
        }

        return $out;
    }

    /**
     * @param  list<string> $matrics
     * @return array<string, object{student_id: int, users_id: ?int, name: ?string, email: ?string, deactivated_at: ?string, programme_code: ?string}>
     */
    private function sp3Students(array $matrics): array
    {
        $out = [];

        foreach (array_chunk($matrics, 1000) as $chunk) {
            DB::table('student as st')
                ->leftJoin('users as u', 'u.id', '=', 'st.users_id')
                ->leftJoin('programmes as p', 'p.programme_id', '=', 'st.programme_id')
                ->whereIn('st.matric_number', $chunk)
                ->get(['st.student_id', 'st.matric_number', 'st.users_id', 'u.name', 'u.email', 'u.deactivated_at', 'p.programme_code'])
                ->each(function ($s) use (&$out) {
                    $out[MatricNumber::normalize($s->matric_number)] = $s;
                });
        }

        return $out;
    }

    /**
     * New enrolments, and dropped ones for students whose rows were all valid.
     *
     * @param array<string, array{type: string, courses: array<string, true>, broken: bool}> $included
     * @param array<string, array{id: int}>                                                    $rows
     */
    private function enrolments(SectionReport $report, array $included, string $code, array $rows): void
    {
        if ($included === []) {
            return;
        }

        $sessionIds = array_column($rows, 'id');
        $sp3        = [];

        foreach (array_chunk(array_keys($included), 1000) as $chunk) {
            DB::table('subject_enrollment as se')
                ->join('student as st', 'st.student_id', '=', 'se.student_id')
                ->join('courses as c', 'c.course_id', '=', 'se.course_id')
                ->whereIn('se.academic_sessions_id', $sessionIds)
                ->whereIn('st.matric_number', $chunk)
                ->get(['se.student_id', 'se.course_id', 'se.academic_sessions_id', 'st.matric_number', 'c.course_code'])
                ->each(function ($r) use (&$sp3) {
                    $sp3[MatricNumber::normalize($r->matric_number) . '|' . self::code($r->course_code)] = $r;
                });
        }

        foreach ($included as $matric => $s) {
            foreach (array_keys($s['courses']) as $course) {
                if (isset($sp3["{$matric}|{$course}"])) {
                    $report->unchanged();
                    continue;
                }

                $report->added("{$matric} / {$course}", ['session' => "{$code} / {$s['type']}"]);
                $this->plan['enrol_add'][] = ['matric' => $matric, 'course_code' => $course, 'session_code' => $code, 'type' => $s['type']];
            }
        }

        $missing = array_filter($sp3, function ($r, $key) use ($included) {
            [$matric, $course] = explode('|', $key, 2);

            return ! isset($included[$matric]['courses'][$course]);
        }, ARRAY_FILTER_USE_BOTH);

        if ($missing === []) {
            return;
        }

        $studentIds = array_values(array_unique(array_map(fn ($r) => (int) $r->student_id, $missing)));
        $chosen     = $this->keyCounts('student_lecturer_assignments', $studentIds, $sessionIds);
        $rated      = $this->keyCounts('evaluation', $studentIds, $sessionIds);

        foreach ($missing as $key => $r) {
            [$matric, $course] = explode('|', $key, 2);
            $label = "{$matric} / {$course}";
            $id    = "{$r->student_id}|{$r->course_id}|{$r->academic_sessions_id}";

            if ($included[$matric]['broken']) {
                $report->flagged($label, 'Not in the file, but the student has rows with errors — kept', 'fix those rows and upload again');
                continue;
            }

            if (isset($rated[$id])) {
                $report->flagged($label, 'Not in the file any more, but already evaluated — kept', 'the evaluation counts');
                continue;
            }

            $report->removed($label, ['reason' => 'not in the file', 'lecturer choices removed' => (string) ($chosen[$id] ?? 0)]);

            $this->plan['enrol_remove'][] = [
                'student_id'           => (int) $r->student_id,
                'course_id'            => (int) $r->course_id,
                'academic_sessions_id' => (int) $r->academic_sessions_id,
                'reason'               => 'not in the file',
            ];
        }

        $report->note('A course a student in this file no longer has is removed with their lecturer choices for it, unless they already evaluated it. Courses starting with J stay enrolled but are never evaluated.');
    }

    /**
     * @param array<string, true>                                                        $typesInUse
     * @param array<string, array{id: int, active: bool, switch_on: bool, selection: bool}> $rows
     */
    private function sessions(SectionReport $report, array $typesInUse, array $rows, string $code): void
    {
        foreach (array_keys($typesInUse) as $type) {
            $row = $rows[$type];
            $key = "{$code} / {$type}";

            if (! $row['active']) {
                $report->flagged($key, 'Session row is not active', 'students will not see it until its status is set to active');
            }

            if ($row['switch_on']) {
                $report->updated($key, ['student lecturer choice' => ['from' => 'off', 'to' => 'on']]);
                $this->plan['selection_on'][] = ['academic_sessions_id' => $row['id']];
            } else {
                $report->unchanged();
            }
        }

        $report->note('Students choose their own lecturers. A session row with no enrolments yet is switched to student lecturer choice; an older row that already holds pre-assigned pairings is never changed.');
    }

    /**
     * "student_id|course_id|academic_sessions_id" => rows in $table.
     *
     * @param  list<int> $studentIds
     * @param  list<int> $sessionIds
     * @return array<string, int>
     */
    private function keyCounts(string $table, array $studentIds, array $sessionIds): array
    {
        $counts = [];

        foreach (array_chunk($studentIds, 1000) as $chunk) {
            DB::table($table)
                ->whereIn('student_id', $chunk)
                ->whereIn('academic_sessions_id', $sessionIds)
                ->selectRaw('student_id, course_id, academic_sessions_id, COUNT(*) AS n')
                ->groupBy('student_id', 'course_id', 'academic_sessions_id')
                ->get()
                ->each(function ($r) use (&$counts) {
                    $counts["{$r->student_id}|{$r->course_id}|{$r->academic_sessions_id}"] = (int) $r->n;
                });
        }

        return $counts;
    }

    private static function code(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }
}
