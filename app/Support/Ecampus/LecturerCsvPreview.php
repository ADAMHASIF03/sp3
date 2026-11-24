<?php

namespace App\Support\Ecampus;

use App\Support\Clic\SectionReport;
use App\Support\StaffNumber;
use Illuminate\Support\Facades\DB;

/**
 * e-Campus lecturer CSV → lecturers who teach in the picked session.
 * Read-only: nothing in SP3 changes here. StudentEnrolmentWriter applies it.
 *
 *   staff_no, full_name, email, faculty_code, course_code   course_code optional
 *   session_code                                            optional check
 *
 * Every lecturer in the file is recorded as teaching in the session
 * (session_lecturers), so students find them with "my lecturer isn't listed".
 * A course_code also makes them a suggestion for that course
 * (teaching_assignments, source 'ecampus') under each session row where
 * students take the course.
 *
 * It only adds. A lecturer already in SP3 (usually from the CLiC fetch)
 * keeps their name; their email and faculty are filled in only when SP3 has
 * none. Nobody is ever removed from a session or a course.
 */
final class LecturerCsvPreview
{
    public const REQUIRED = ['staff_no', 'full_name'];

    public const OPTIONAL = ['email', 'faculty_code', 'course_code', 'session_code'];

    /** @var array<string, list<array<string, mixed>>> */
    private array $plan = [];

    /**
     * @param list<string> $excludedStaffPrefixes e.g. ['JK']
     * @param list<string> $excludedFaculties     e.g. ['NA'], treated as no faculty
     */
    public function __construct(
        private readonly array $excludedStaffPrefixes,
        private readonly array $excludedFaculties,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            array_values(config('evaluation.clic_staff_exclude_prefixes', [])),
            array_values(config('evaluation.clic_faculty_exclude', [])),
        );
    }

    /**
     * @return array{sections: array<string, array<string, mixed>>, plan: array<string, list<array<string, mixed>>>}
     *
     * @throws CsvFileError for a problem with the whole file (nothing is previewed)
     */
    public function preview(string $path, string $sessionCode): array
    {
        $this->plan = ['lecturer' => [], 'pool_add' => []];

        $csv  = CsvRows::read($path, self::REQUIRED, self::OPTIONAL);
        $code = self::code($sessionCode);

        SessionCheck::assertRowsMatch($csv['rows'], $code);

        if (! DB::table('academic_sessions')->where('session_code', $code)->exists()) {
            throw new CsvFileError("Session {$code} is not in SP3.");
        }

        $report = new SectionReport('Lecturer');
        $pool   = new SectionReport('Course suggestions');
        $groups = $this->group($csv['rows'], $report);

        $sp3 = DB::table('lecturers as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.users_id')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->leftJoin('departments as d', 'd.department_id', '=', 'l.department_id')
            ->whereNotNull('l.staff_number')
            ->get(['l.lecturer_id', 'l.staff_number', 'l.users_id', 'l.faculty_set_by', 'l.faculty_flag', 'l.department_id', 'u.name', 'u.email', 'f.faculty_code'])
            ->keyBy(fn ($l) => StaffNumber::normalize($l->staff_number));

        $teachingHere = DB::table('session_lecturers')->where('session_code', $code)
            ->pluck('lecturer_id')->mapWithKeys(fn ($id) => [(int) $id => true])->all();

        $emails     = new EmailClaims();
        $courseRows = $this->courseSessionRows($code);
        $existingTa = $this->existingPool($code);

        foreach ($groups as $staff => $g) {
            if ($g['conflict'] !== null) {
                $report->skipped($staff, 'Different details on different rows', $g['conflict']);
                continue;
            }

            $existing = $sp3->get($staff);
            $faculty  = $g['faculty'];

            if ($existing === null) {
                $email = $emails->usable($report, $staff, $g['email'], null);

                if ($email === null) {
                    $report->flagged($staff, 'No email — cannot sign in to see results yet', 'students can still choose them');
                }

                $report->added($staff, ['name' => $g['name'], 'email' => $email, 'faculty' => $faculty, 'teaching in' => $code]);
                $this->plan['lecturer'][] = [
                    'session_code' => $code, 'staff' => $staff, 'name' => $g['name'], 'email' => $email,
                    'faculty_code' => $faculty, 'write_faculty' => $faculty !== null, 'faculty_flag' => null,
                ];
            } else {
                $this->existingLecturer($report, $emails, $staff, $g, $existing, isset($teachingHere[(int) $existing->lecturer_id]), $code);
            }

            foreach ($g['courses'] as $course) {
                $types = $courseRows[$course] ?? [];

                if ($types === []) {
                    $pool->skipped("{$staff} / {$course}", 'No students in this course yet', "upload the student file for {$code} first, then this file again");
                    continue;
                }

                foreach ($types as $type => $sessionId) {
                    if ($existing !== null && isset($existingTa["{$existing->lecturer_id}|{$course}|{$sessionId}"])) {
                        $pool->unchanged();
                        continue;
                    }

                    $pool->added("{$staff} / {$course}", ['session' => "{$code} / {$type}"]);
                    $this->plan['pool_add'][] = ['staff' => $staff, 'course_code' => $course, 'session_code' => $code, 'type' => $type];
                }
            }
        }

        $report->note("Everyone in this file is recorded as teaching in {$code}, so students can find them by name. Lecturers already in SP3 keep their name; their email and faculty are filled in only when SP3 has none. Nobody is removed.");
        $pool->note('A course_code makes the lecturer a suggestion for that course, under each session row where students take it. Students can still pick any lecturer teaching in the session.');

        return [
            'sections' => ['lecturer' => $report->toArray(), 'pool' => $pool->toArray()],
            'plan'     => $this->plan,
        ];
    }

    // ------------------------------------------------------------------

    /**
     * @param array{name: string, email: ?string, faculty: ?string} $g
     */
    private function existingLecturer(SectionReport $report, EmailClaims $emails, string $staff, array $g, object $existing, bool $teaching, string $code): void
    {
        $hasEmail = filled($existing->email);
        $email    = $hasEmail ? null : $emails->usable($report, $staff, $g['email'], $existing->users_id !== null ? (int) $existing->users_id : null);
        $faculty  = $g['faculty'];

        // Only for a lecturer with no faculty, no department and not set by an admin.
        $writeFaculty = $faculty !== null
            && $existing->faculty_code === null
            && $existing->department_id === null
            && $existing->faculty_set_by !== 'admin';

        if ($faculty !== null && $existing->faculty_code !== null && self::code($existing->faculty_code) !== $faculty) {
            $report->flagged($staff, 'Faculty differs from SP3', 'SP3 has ' . self::code($existing->faculty_code) . "; the file says {$faculty} — SP3 kept");
        }

        $old = ["teaching in {$code}" => $teaching ? 'yes' : 'no'];
        $new = ["teaching in {$code}" => 'yes'];

        if ($email !== null) {
            $old['email'] = null;
            $new['email'] = $email;
        }

        if ($writeFaculty) {
            $old['faculty'] = null;
            $new['faculty'] = $faculty;
        }

        $diff = SectionReport::diff($old, $new);

        if ($diff === []) {
            $report->unchanged();

            return;
        }

        $report->updated($staff, $diff);

        // The writer always writes name and faculty_flag: hand it what SP3 has.
        $this->plan['lecturer'][] = [
            'session_code'  => $code,
            'staff'         => $staff,
            'name'          => $existing->users_id !== null ? ($existing->name ?? $g['name']) : $g['name'],
            'email'         => $email,
            'faculty_code'  => $writeFaculty ? $faculty : null,
            'write_faculty' => $writeFaculty,
            'faculty_flag'  => $existing->faculty_flag,
        ];
    }

    /**
     * Valid rows grouped by staff number. A row with a problem is skipped
     * with its reason; the lecturer is still imported from their other rows.
     *
     * @param  list<array{line: int, data: array<string, ?string>}> $rows
     * @return array<string, array{name: string, email: ?string, faculty: ?string, courses: list<string>, conflict: ?string, first: int, details: array<string, string>}>
     */
    private function group(array $rows, SectionReport $report): array
    {
        $faculties = DB::table('faculty')->pluck('faculty_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true])->all();
        $courses   = DB::table('courses')->pluck('course_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true])->all();
        $excludedFaculty = array_fill_keys(array_map(self::code(...), $this->excludedFaculties), true);

        $groups = [];

        foreach ($rows as $r) {
            $d     = $r['data'];
            $staff = StaffNumber::normalize($d['staff_no'] ?? null);

            if ($staff === '') {
                $report->skipped("row {$r['line']}", 'Missing staff_no', (string) ($d['full_name'] ?? ''));
                continue;
            }

            if ($this->staffExcluded($staff)) {
                $report->skipped($staff, 'Excluded in config/evaluation.php', (string) ($d['full_name'] ?? ''));
                continue;
            }

            $faculty = self::code($d['faculty_code'] ?? null);
            $faculty = $faculty === '' || isset($excludedFaculty[$faculty]) ? null : $faculty;
            $course  = self::code($d['course_code'] ?? null);

            $problem = match (true) {
                ($d['full_name'] ?? null) === null              => ['Missing full_name', ''],
                $faculty !== null && ! isset($faculties[$faculty]) => ['Faculty not in SP3', "{$faculty} — add it in step 1, then upload again"],
                $course !== '' && ! isset($courses[$course])    => ['Course not in SP3', "{$course} — add it in step 4, then upload again"],
                default                                          => null,
            };

            if ($problem !== null) {
                $report->skipped("{$staff} (row {$r['line']})", $problem[0], $problem[1]);
                continue;
            }

            $details = [
                'name'    => (string) preg_replace('/\s+/', ' ', (string) $d['full_name']),
                'email'   => strtolower((string) ($d['email'] ?? '')),
                'faculty' => (string) $faculty,
            ];

            if (! isset($groups[$staff])) {
                $groups[$staff] = [
                    'name' => $details['name'], 'email' => $details['email'] === '' ? null : $details['email'],
                    'faculty' => $faculty, 'courses' => [], 'conflict' => null,
                    'first' => $r['line'], 'details' => $details,
                ];
            } elseif ($groups[$staff]['conflict'] === null && $groups[$staff]['details'] !== $details) {
                $field = array_key_first(array_diff_assoc($details, $groups[$staff]['details']));
                $groups[$staff]['conflict'] = "{$field} differs between row {$groups[$staff]['first']} and row {$r['line']}";
            }

            if ($course !== '' && ! in_array($course, $groups[$staff]['courses'], true)) {
                $groups[$staff]['courses'][] = $course;
            }
        }

        // Only valid rows build a lecturer; a skipped row is only reported.
        return $groups;
    }
    /** @return array<string, array<string, int>> course code => [type code => academic_sessions_id] where students take it */
    private function courseSessionRows(string $code): array
    {
        $out = [];

        DB::table('subject_enrollment as se')
            ->join('academic_sessions as a', 'a.academic_sessions_id', '=', 'se.academic_sessions_id')
            ->join('programme_types as t', 't.id', '=', 'a.programme_type_id')
            ->join('courses as c', 'c.course_id', '=', 'se.course_id')
            ->where('a.session_code', $code)
            ->distinct()
            ->get(['c.course_code', 't.code', 'a.academic_sessions_id'])
            ->each(function ($r) use (&$out) {
                $out[self::code($r->course_code)][self::code($r->code)] = (int) $r->academic_sessions_id;
            });

        return $out;
    }

    /** @return array<string, true> "lecturer_id|COURSE|academic_sessions_id" already in the pool (any source) */
    private function existingPool(string $code): array
    {
        return DB::table('teaching_assignments as ta')
            ->join('academic_sessions as a', 'a.academic_sessions_id', '=', 'ta.academic_sessions_id')
            ->join('courses as c', 'c.course_id', '=', 'ta.course_id')
            ->where('a.session_code', $code)
            ->get(['ta.lecturer_id', 'c.course_code', 'ta.academic_sessions_id'])
            ->mapWithKeys(fn ($r) => ["{$r->lecturer_id}|" . self::code($r->course_code) . "|{$r->academic_sessions_id}" => true])
            ->all();
    }

    private function staffExcluded(string $staff): bool
    {
        foreach ($this->excludedStaffPrefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($staff, self::code($prefix))) {
                return true;
            }
        }

        return false;
    }

    private static function code(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }
}
