<?php

namespace App\Support\Clic;

use App\Support\MatricNumber;
use App\Support\StaffNumber;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Compares CLiC with SP3 for fetch sections 1–5 and reports what an apply
 * WOULD change. Read-only on both sides: nothing in SP3 is written here.
 *
 *   1 Faculty            matched on faculty code
 *   2 Programme          matched on programme code; level + study mode → type
 *   3 Academic session   matched on session code + programme type. One CLiC
 *                        session becomes one SP3 row per programme type that
 *                        the included students (section 6) actually bring.
 *   4 Course             matched on course code
 *   5 Course ↔ programme matched on course code + programme code
 *   6 Student (+ user)   matched on matric number. Included only when CLiC
 *                        says REGISTERED, the programme is included, the
 *                        student has a registered course in their CURRENT
 *                        semester AND belongs to a group of this session.
 *   6b Account           who can sign in: deactivate students who left
 *                        (CLiC status not active), switch back on returners.
 *   7 Enrolment          matched on matric + course within this session code;
 *                        stored under the student's programme-type row.
 *                        Dropped courses: see enrolments().
 *   8 Lecturer (+ user)  everyone teaching in the session (course or group
 *                        tag), matched on staff number without leading zeros.
 *   8b Lecturer account  who can sign in: sign out SP3 lecturers CLiC marks
 *                        inactive, switch back on the ones the fetch signed
 *                        out (LecturerSignOut).
 *   9 Lecturer pool      lecturer_course_groups only: lecturer + course under
 *                        the session row of the GROUP's programme type.
 *
 * Codes are compared trimmed and upper-cased. Running it twice against the
 * same data gives the same report (no timestamps inside).
 */
final class ClicPreview
{
    /**
     * Full, uncapped list of what "Apply reference data" must write — the
     * report only keeps counts and the first rows. Filled by sections 1–5
     * and read by ReferenceDataWriter.
     *
     * @var array{faculty: list<array<string, ?string>>, programme: list<array<string, ?string>>, course: list<array<string, ?string>>, course_programme: list<array{course_code: string, programme_code: string}>}
     */
    private array $plan = ['faculty' => [], 'programme' => [], 'academic_session' => [], 'course' => [], 'course_programme' => [],
            'student' => [], 'deactivate' => [], 'reactivate' => [], 'enrol_add' => [], 'enrol_remove' => [],
            'lecturer' => [], 'lecturer_deactivate' => [], 'lecturer_reactivate' => [], 'pool_add' => []];

    /** @var array<string, true> faculty codes never brought into SP3 */
    private readonly array $excludedFaculties;

    /** @var array<string, true> CLiC academic statuses that count as "still studying" */
    private readonly array $activeStatuses;

    /** @var list<string> staff number prefixes never brought in (JK = co-curricular instructors) */
    private readonly array $excludedStaffPrefixes;

    /** @var array<string, true> faculty codes that win a tie when a lecturer has several */
    private readonly array $academicFaculties;

    /** @var array<string, string> email => who claimed it earlier in THIS run (students and lecturers) */
    private array $emailClaimedBy = [];

    /**
     * @param list<string> $excludedFaculties     e.g. ['NA'] — CLiC's "NOT AVAILABLE" placeholder
     * @param list<string> $activeStatuses        e.g. ['REGISTERED', 'CHANGE PROGRAM']
     * @param list<string> $excludedStaffPrefixes e.g. ['JK']
     * @param list<string> $academicFaculties     e.g. ['S1', 'S2', …]
     */
    public function __construct(
        private readonly ClicReader $clic,
        private readonly ProgrammeTypeMap $types,
        array $excludedFaculties = [],
        array $activeStatuses = ['REGISTERED', 'CHANGE PROGRAM'],
        array $excludedStaffPrefixes = [],
        array $academicFaculties = [],
    ) {
        $this->excludedStaffPrefixes = array_values(array_filter(array_map(self::code(...), $excludedStaffPrefixes)));

        $set = [];
        foreach ($academicFaculties as $code) {
            $set[self::code($code)] = true;
        }
        $this->academicFaculties = $set;

        $set = [];
        foreach ($excludedFaculties as $code) {
            $set[self::code($code)] = true;
        }
        $this->excludedFaculties = $set;

        $set = [];
        foreach ($activeStatuses as $status) {
            $set[self::code($status)] = true;
        }
        $this->activeStatuses = $set;
    }

    public static function fromConfig(): self
    {
        return new self(
            ClicReader::fromConfig(),
            ProgrammeTypeMap::fromConfig(),
            array_values(config('evaluation.clic_faculty_exclude', [])),
            array_values(config('evaluation.clic_active_statuses', ['REGISTERED', 'CHANGE PROGRAM'])),
            array_values(config('evaluation.clic_staff_exclude_prefixes', [])),
            array_values(config('evaluation.academic_faculty_codes', [])),
        );
    }

    /**
     * The full plan from the last run() / reference() — what the apply jobs
     * write. Never stored in the report (it is uncapped and large).
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function plan(): array
    {
        return $this->plan;
    }

    /**
     * What "Apply reference data" recomputes and writes: faculty, programme,
     * academic session, course, course ↔ programme.
     *
     * Academic session rows depend on which programme types have students,
     * so the student section is worked out too — but not returned or written.
     *
     * @return array{sections: array<string, array<string, mixed>>, plan: array<string, list<array<string, ?string>>>}
     */
    public function reference(string $sessionCode): array
    {
        $this->resetPlan();

        $session = $this->clic->session($sessionCode);

        if ($session === null) {
            throw new RuntimeException("Session {$sessionCode} was not found in CLiC.");
        }

        [$faculty, $newFacultyCodes] = $this->faculties();
        [$programme, $includedProgs] = $this->programmes($newFacultyCodes);
        [$course, $newCourseCodes]   = $this->courses();
        [, $typeCounts]              = $this->students($session['code'], $includedProgs);

        return [
            'sections' => [
                'faculty'          => $faculty->toArray(),
                'programme'        => $programme->toArray(),
                'academic_session' => $this->academicSession($session, $typeCounts)->toArray(),
                'course'           => $course->toArray(),
                'course_programme' => $this->courseProgrammes($includedProgs, $newCourseCodes)->toArray(),
            ],
            'plan' => $this->plan,
        ];
    }

    /** @return array{session: array<string, ?string>, sections: array<string, array<string, mixed>>} */
    public function run(string $sessionCode): array
    {
        $this->resetPlan();

        $session = $this->clic->session($sessionCode);

        if ($session === null) {
            throw new RuntimeException("Session {$sessionCode} was not found in CLiC.");
        }

        [$faculty, $newFacultyCodes] = $this->faculties();
        [$programme, $includedProgs] = $this->programmes($newFacultyCodes);
        [$course, $newCourseCodes]   = $this->courses();
        [$student, $typeCounts, $includedStudents, $account, $leftStudents] = $this->students($session['code'], $includedProgs);

        $enrolment = $this->enrolments($session['code'], $includedStudents, $leftStudents, $newCourseCodes);

        [$lecturer, $includedLecturers, $taggedStaff] = $this->lecturers($session['code'], $newFacultyCodes);
        $lecturerAccount = $this->lecturerAccounts($session['code'], $taggedStaff);
        $pool = $this->pool($session['code'], $includedLecturers, $includedProgs, $typeCounts, $newCourseCodes);

        // Section 3 needs section 6 (which programme types have students),
        // but stays third in the report to match the spec's numbering.
        return [
            'session'  => $session + ['academic_year' => self::academicYear($session['name'] ?? null)],
            'sections' => [
                'faculty'          => $faculty->toArray(),
                'programme'        => $programme->toArray(),
                'academic_session' => $this->academicSession($session, $typeCounts)->toArray(),
                'course'           => $course->toArray(),
                'course_programme' => $this->courseProgrammes($includedProgs, $newCourseCodes)->toArray(),
                'student'          => $student->toArray(),
                'account'          => $account->toArray(),
                'enrolment'        => $enrolment->toArray(),
                'lecturer'         => $lecturer->toArray(),
                'lecturer_account' => $lecturerAccount->toArray(),
                'pool'             => $pool->toArray(),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // 1 · Faculty
    // ------------------------------------------------------------------

    /** @return array{0: SectionReport, 1: array<string, true>} report, codes that would be added */
    private function faculties(): array
    {
        $report = new SectionReport('Faculty');
        $sp3    = DB::table('faculty')->get(['faculty_code', 'faculty_name'])
            ->keyBy(fn ($f) => self::code($f->faculty_code));
        $seen   = [];
        $new    = [];

        foreach ($this->clic->faculties() as $row) {
            $code = self::code($row['faculty_code']);

            if ($code === '') {
                $report->skipped('(blank)', 'No faculty code in CLiC', (string) $row['faculty_name']);
                continue;
            }

            if (isset($this->excludedFaculties[$code])) {
                $report->skipped($code, 'Excluded in config/evaluation.php', (string) $row['faculty_name']);
                continue;
            }

            if (isset($seen[$code])) {
                $report->skipped($code, 'Duplicate code in CLiC');
                continue;
            }

            $seen[$code] = true;
            $fields      = ['faculty_name' => $row['faculty_name']];
            $existing    = $sp3->get($code);

            if ($existing === null) {
                $report->added($code, $fields);
                $this->plan['faculty'][] = ['faculty_code' => $code] + $fields;
                $new[$code] = true;
                continue;
            }

            $diff = SectionReport::diff(['faculty_name' => $existing->faculty_name], $fields);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($code, $diff);
                $this->plan['faculty'][] = ['faculty_code' => $code] + $fields;
            }
        }

        return [$report, $new];
    }

    // ------------------------------------------------------------------
    // 2 · Programme
    // ------------------------------------------------------------------

    /**
     * @param  array<string, true> $newFacultyCodes faculties section 1 would add
     * @return array{0: SectionReport, 1: array<string, string>} report, included programme code => type code
     */
    private function programmes(array $newFacultyCodes): array
    {
        $report    = new SectionReport('Programme');
        $typeIds   = DB::table('programme_types')->pluck('id', 'code');
        $sp3Fac    = DB::table('faculty')->pluck('faculty_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true]);
        $sp3       = DB::table('programmes as pr')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'pr.faculty_id')
            ->leftJoin('programme_types as t', 't.id', '=', 'pr.programme_type_id')
            ->get(['pr.programme_code', 'pr.programme_name', 'pr.level', 'f.faculty_code', 't.code as type_code'])
            ->keyBy(fn ($p) => self::code($p->programme_code));

        // One CLiC row per programme + study mode → group per programme.
        $grouped = [];

        foreach ($this->clic->programmes() as $row) {
            $code = self::code($row['programme_code']);

            if ($code === '') {
                $report->skipped('(blank)', 'No programme code in CLiC', (string) $row['programme_name']);
                continue;
            }

            $grouped[$code]['row'] ??= $row;

            if ($row['study_mode'] !== null) {
                $grouped[$code]['modes'][self::code($row['study_mode'])] = true;
            }
        }

        $included = [];

        foreach ($grouped as $code => $group) {
            $row   = $group['row'];
            $modes = array_keys($group['modes'] ?? []);

            if (! $this->types->levelInScope($row['level'])) {
                $report->skipped($code, 'Out-of-scope level', (string) $row['level']);
                continue;
            }

            if ($modes === []) {
                $report->skipped($code, 'No study plan in CLiC');
                continue;
            }

            if (count($modes) > 1) {
                // The spec relies on one type per programme. If CLiC ever has
                // both FT and PT plans for one programme, a person decides.
                $report->skipped($code, 'More than one study mode', implode(', ', $modes));
                continue;
            }

            $typeCode = $this->types->typeCodeFor($row['level'], $modes[0]);

            if ($typeCode === null) {
                $report->skipped($code, 'Study mode not evaluated in SP3', "{$row['level']} / {$modes[0]}");
                continue;
            }

            if (! isset($typeIds[$typeCode])) {
                $report->skipped($code, 'Programme type missing in SP3', "{$typeCode} — run ProgrammeTypeSeeder");
                continue;
            }

            $faculty = self::code($row['faculty_code']);

            if ($faculty === '') {
                $report->skipped($code, 'No faculty in CLiC');
                continue;
            }

            if (! isset($sp3Fac[$faculty]) && ! isset($newFacultyCodes[$faculty])) {
                $report->skipped($code, 'Unknown faculty', $faculty);
                continue;
            }

            $included[$code] = $typeCode;

            $fields = [
                'programme_name' => $row['programme_name'],
                'faculty_code'   => $faculty,
                'type'           => $typeCode,
                'level'          => $row['level'],
            ];

            $existing = $sp3->get($code);

            if ($existing === null) {
                $report->added($code, $fields);
                $this->plan['programme'][] = ['programme_code' => $code] + $fields;
                continue;
            }

            // level is written for NEW programmes only: CLiC says IJAZAH /
            // DIPLOMA / ASASI, SP3 keeps its own wording on existing rows.
            unset($fields['level']);

            $diff = SectionReport::diff([
                'programme_name' => $existing->programme_name,
                'faculty_code'   => self::code($existing->faculty_code),
                'type'           => $existing->type_code,
            ], $fields);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($code, $diff);
                $this->plan['programme'][] = ['programme_code' => $code] + $fields + ['level' => null];
            }
        }

        return [$report, $included];
    }

    // ------------------------------------------------------------------
    // 3 · Academic session — one row per programme type with students
    // ------------------------------------------------------------------

    /**
     * Copied from CLiC: session_code ← code, term ← session,
     * academic_year ← the "2026/2027" part of name.
     * NOT copied: dates, PDP dates, evaluation window (admin sets them), and
     * status — CLiC marks several sessions Y at once, while SP3's status Y
     * means "THE current session for this programme type". New rows start
     * as N; the admin switches the right one on.
     *
     * @param array<string, ?string> $session
     * @param array<string, int>     $typeCounts programme type code => students
     */
    private function academicSession(array $session, array $typeCounts): SectionReport
    {
        $report = new SectionReport('Academic session');
        $code   = (string) $session['code'];
        $year   = self::academicYear($session['name'] ?? null);
        $term   = $session['term'];

        $sp3 = DB::table('academic_sessions as s')
            ->join('programme_types as t', 't.id', '=', 's.programme_type_id')
            ->where('s.session_code', $code)
            ->get(['t.code as type_code', 's.academic_year', 's.term', 's.status', 's.student_selection'])
            ->keyBy('type_code');

        ksort($typeCounts);

        foreach ($typeCounts as $typeCode => $students) {
            $key      = "{$code} / {$typeCode}";
            $fields   = ['academic_year' => $year, 'term' => $term, 'student selection' => 'yes'];
            $existing = $sp3->get($typeCode);

            $planRow  = ['session_code' => $code, 'type' => $typeCode] + $fields;

            if ($existing === null) {
                $report->added($key, $fields + ['status' => 'N (admin activates)', 'students' => (string) $students]);
                $this->plan['academic_session'][] = $planRow;
                continue;
            }

            $diff = SectionReport::diff([
                'academic_year'     => $existing->academic_year,
                'term'              => $existing->term,
                'student selection' => $existing->student_selection ? 'yes' : 'no',
            ], $fields);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($key, $diff);
                $this->plan['academic_session'][] = $planRow;
            }
        }

        // An SP3 row for a type with no students this time is left alone.
        foreach ($sp3 as $typeCode => $row) {
            if (! isset($typeCounts[$typeCode])) {
                $report->flagged("{$code} / {$typeCode}", 'In SP3 but no students in this fetch', 'kept as it is');
            }
        }

        $report->note(sprintf(
            'CLiC: %s — %s (term %s, %s). Dates, PDP dates, the evaluation window and status are set by the admin.',
            $code,
            $session['name'] ?? '?',
            $term ?? '?',
            $year ?? 'year unknown',
        ));

        return $report;
    }

    // ------------------------------------------------------------------
    // 4 · Course
    // ------------------------------------------------------------------

    /** @return array{0: SectionReport, 1: array<string, true>} report, codes that would be added */
    private function courses(): array
    {
        $report = new SectionReport('Course');
        $sp3    = DB::table('courses')->get(['course_code', 'course_name'])
            ->keyBy(fn ($c) => self::code($c->course_code));
        $seen   = [];
        $new    = [];

        foreach ($this->clic->courses() as $row) {
            $code = self::code($row['course_code']);

            if ($code === '') {
                $report->skipped('(blank)', 'No course code in CLiC', (string) $row['course_name']);
                continue;
            }

            if (isset($seen[$code])) {
                $report->skipped($code, 'Duplicate code in CLiC', (string) $row['course_name']);
                continue;
            }

            $seen[$code] = true;
            $fields      = ['course_name' => $row['course_name']];
            $existing    = $sp3->get($code);

            if ($existing === null) {
                $report->added($code, $fields);
                $this->plan['course'][] = ['course_code' => $code] + $fields;
                $new[$code] = true;
                continue;
            }

            $diff = SectionReport::diff(['course_name' => $existing->course_name], $fields);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($code, $diff);
                $this->plan['course'][] = ['course_code' => $code] + $fields;
            }
        }

        return [$report, $new];
    }

    // ------------------------------------------------------------------
    // 5 · Course ↔ programme
    // ------------------------------------------------------------------

    /**
     * @param array<string, string> $includedProgrammes programme code => type code (section 2)
     * @param array<string, true>   $newCourses         course codes section 4 would add
     */
    private function courseProgrammes(array $includedProgrammes, array $newCourses): SectionReport
    {
        $report = new SectionReport('Course ↔ programme');

        $sp3Courses = DB::table('courses')->pluck('course_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true]);

        $sp3Links = DB::table('course_programme as cp')
            ->join('courses as c', 'c.course_id', '=', 'cp.course_id')
            ->join('programmes as p', 'p.programme_id', '=', 'cp.programme_id')
            ->get(['c.course_code', 'p.programme_code'])
            ->mapWithKeys(fn ($l) => [self::code($l->course_code) . '|' . self::code($l->programme_code) => true]);

        foreach ($this->clic->courseProgrammes() as $row) {
            $course    = self::code($row['course_code']);
            $programme = self::code($row['programme_code']);
            $key       = "{$course} ↔ {$programme}";

            if ($course === '' || $programme === '') {
                $report->skipped($key, 'Blank course or programme code');
                continue;
            }

            if (! isset($includedProgrammes[$programme])) {
                $report->skipped($key, 'Programme not included', 'see the Programme section');
                continue;
            }

            if (! isset($sp3Courses[$course]) && ! isset($newCourses[$course])) {
                $report->skipped($key, 'Unknown course', $course);
                continue;
            }

            if (isset($sp3Links["{$course}|{$programme}"])) {
                $report->unchanged();
                continue;
            }

            $link = ['course_code' => $course, 'programme_code' => $programme];
            $report->added($key, $link);
            $this->plan['course_programme'][] = $link;
        }

        return $report;
    }

    // ------------------------------------------------------------------
    // 6 · Student (+ user account)
    // ------------------------------------------------------------------

    /**
     * @param  array<string, string> $includedProgrammes programme code => type code (section 2)
     * Also decides who can sign in (the "Account" report): a student whose
     * CLiC academic status is not in clic_active_statuses (QUIT, DEFERRED,
     * GRADUATED…) is deactivated; a deactivated student who is included
     * again (back to REGISTERED, with a group) is switched back on.
     *
     * @return array{0: SectionReport, 1: array<string, int>, 2: array<string, array{matric: string, type: string}>, 3: SectionReport, 4: array<string, string>}
     *         report, programme type code => students, CLiC student id => included student,
     *         account report, matric => CLiC status of students who have left
     */
    private function students(string $sessionCode, array $includedProgrammes): array
    {
        $report     = new SectionReport('Student');
        $account    = new SectionReport('Account (sign-in)');
        $typeCounts = [];
        $included   = [];
        $left       = [];

        $withCourse = $this->clic->studentIdsWithCurrentCourses();
        $inGroup    = $this->clic->studentIdsInSessionGroups($sessionCode);

        // SP3 side: student by matric, with its account and programme.
        $sp3 = DB::table('student as st')
            ->leftJoin('users as u', 'u.id', '=', 'st.users_id')
            ->leftJoin('programmes as p', 'p.programme_id', '=', 'st.programme_id')
            ->get(['st.matric_number', 'st.users_id', 'u.name', 'u.email', 'u.deactivated_at', 'p.programme_code'])
            ->keyBy(fn ($s) => MatricNumber::normalize($s->matric_number));

        // users.email is UNIQUE: who owns each email today.
        $emailOwner = DB::table('users')
            ->whereNotNull('email')->where('email', '<>', '')
            ->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email) => [strtolower(trim($email)) => (int) $id])
            ->all();

        // Newest academic record per matric wins (rows come ordered by record id).
        $latest = [];

        foreach ($this->clic->students() as $row) {
            $matric = MatricNumber::normalize($row['matric_no']);

            if ($matric === '') {
                $report->skipped('(blank)', 'No matric number in CLiC', (string) $row['full_name']);
                continue;
            }

            $latest[$matric] = $row;
        }


        foreach ($latest as $matric => $row) {
            $programme = self::code($row['programme_code']);
            $status    = self::code($row['academic_status']);
            $existing  = $sp3->get($matric);

            if (! isset($this->activeStatuses[$status])) {
                $report->skipped($matric, "Not studying ({$status})", $programme);

                if ($existing !== null) {
                    // Their enrolments in this session follow the dropped-course rule.
                    $left[$matric] = $status;

                    if ($existing->deactivated_at === null) {
                        $reason = "CLiC: {$status}";
                        $account->updated($matric, ['sign-in' => ['from' => 'active', 'to' => "deactivated ({$reason})"]]);
                        $this->plan['deactivate'][] = ['matric' => $matric, 'reason' => $reason];
                    }
                }

                continue;
            }

            if (! isset($includedProgrammes[$programme])) {
                $report->skipped($matric, 'Programme not included', $programme);
                continue;
            }

            if (! isset($withCourse[(string) $row['clic_student_id']])) {
                $report->skipped($matric, 'No registered course this semester', $programme);
                continue;
            }

            if (! isset($inGroup[(string) $row['clic_student_id']])) {
                $report->skipped($matric, "No group in session {$sessionCode}", $programme);
                continue;
            }

            $typeCode = $includedProgrammes[$programme];
            $typeCounts[$typeCode] = ($typeCounts[$typeCode] ?? 0) + 1;
            $included[(string) $row['clic_student_id']] = ['matric' => $matric, 'type' => $typeCode];

            $email = $this->usableEmail($report, $matric, $row['email'], $existing?->users_id, $emailOwner, $this->emailClaimedBy);

            if ($existing !== null && $existing->deactivated_at !== null) {
                $account->updated($matric, ['sign-in' => ['from' => 'deactivated', 'to' => 'active']]);
                $this->plan['reactivate'][] = ['matric' => $matric];
            }

            $planRow = ['matric' => $matric, 'name' => $row['full_name'], 'email' => $email, 'programme_code' => $programme];

            $fields = [
                'name'           => $row['full_name'],
                'email'          => $email,
                'programme_code' => $programme,
            ];

            if ($existing === null) {
                $report->added($matric, $fields + ['type' => $typeCode]);
                $this->plan['student'][] = $planRow;
                continue;
            }

            $old = [
                'name'           => $existing->name,
                'email'          => $existing->email,
                'programme_code' => self::code($existing->programme_code),
            ];

            // A missing / unusable CLiC email never wipes the one SP3 has.
            if ($email === null) {
                unset($fields['email'], $old['email']);
            }

            $diff = SectionReport::diff($old, $fields);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($matric, $diff);
                $this->plan['student'][] = $planRow;
            }
        }

        $report->note('New students also get an SP3 user account (role Student). They sign in with their matric number or email.');
        $account->note('A student CLiC no longer has as studying cannot sign in. They are switched back on automatically once CLiC has them as REGISTERED again. Evaluations they already made always stay.');

        return [$report, $typeCounts, $included, $account, $left];
    }

    // ------------------------------------------------------------------
    // 7 · Enrolment — each included student's courses this semester
    // ------------------------------------------------------------------

    /**
     * subject_enrollment for this session: student + course, under the
     * session row of the STUDENT'S programme type (262 / ASASI-FT, 262 / DD-FT).
     *
     * Missing from CLiC ("dropped") — the rule agreed on 11 Nov 2026:
     *   no evaluation for that course → remove the enrolment AND any lecturer
     *       choices for it (each choice logged as a "remove" by the fetch);
     *   already evaluated → keep the enrolment and the evaluation.
     * Applied to students included in this fetch and to students who have
     * LEFT (CLiC status not active). A student skipped for a temporary reason
     * (e.g. no 262 group yet) keeps every enrolment — one bad CLiC day must
     * not wipe them.
     *
     * @param array<string, array{matric: string, type: string}> $includedStudents CLiC student id => student
     * @param array<string, string>                              $leftStudents     matric => CLiC status
     * @param array<string, true>                                $newCourses       course codes section 4 would add
     */
    private function enrolments(string $sessionCode, array $includedStudents, array $leftStudents, array $newCourses): SectionReport
    {
        $report     = new SectionReport('Enrolment');
        $sp3Courses = DB::table('courses')->pluck('course_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true]);

        // CLiC: "MATRIC|COURSE" => type code
        $clic       = [];
        $typeCounts = [];

        foreach ($this->clic->currentRegistrations() as $row) {
            $student = $includedStudents[(string) $row['clic_student_id']] ?? null;

            if ($student === null) {
                continue; // not included — already explained in the Student section
            }

            $course = self::code($row['course_code']);
            $label  = "{$student['matric']} / {$course}";

            if ($course === '') {
                $report->skipped($label, 'Blank course code in CLiC');
                continue;
            }

            if (! isset($sp3Courses[$course]) && ! isset($newCourses[$course])) {
                $report->skipped($label, 'Unknown course', 'not in any in-scope study plan');
                continue;
            }

            $clic["{$student['matric']}|{$course}"] = $student['type'];
        }

        // NOTE: $clic is in CLiC order; sp3 is keyed the same way.

        // SP3: what this session already holds, for every programme type.
        $sp3 = DB::table('subject_enrollment as se')
            ->join('academic_sessions as a', 'a.academic_sessions_id', '=', 'se.academic_sessions_id')
            ->join('student as st', 'st.student_id', '=', 'se.student_id')
            ->join('courses as c', 'c.course_id', '=', 'se.course_id')
            ->leftJoin('programme_types as t', 't.id', '=', 'a.programme_type_id')
            ->where('a.session_code', $sessionCode)
            ->get(['se.student_id', 'se.course_id', 'se.academic_sessions_id', 'st.matric_number', 'c.course_code', 't.code as type_code'])
            ->keyBy(fn ($r) => MatricNumber::normalize($r->matric_number) . '|' . self::code($r->course_code));

        foreach ($clic as $key => $typeCode) {
            $typeCounts[$typeCode] = ($typeCounts[$typeCode] ?? 0) + 1;
            [$matric, $course]     = explode('|', $key, 2);

            if (isset($sp3[$key])) {
                $report->unchanged();
                continue;
            }

            $report->added("{$matric} / {$course}", ['session' => "{$sessionCode} / {$typeCode}"]);
            $this->plan['enrol_add'][] = ['matric' => $matric, 'course_code' => $course, 'session_code' => $sessionCode, 'type' => $typeCode];
        }

        $this->droppedEnrolments($report, $sp3->diffKeys($clic), $includedStudents, $leftStudents);

        ksort($typeCounts);
        $report->note('Enrolments per session row: ' . ($typeCounts === []
            ? 'none'
            : implode(', ', array_map(fn ($t, $n) => "{$sessionCode} / {$t}: " . number_format($n), array_keys($typeCounts), $typeCounts))
        ) . '. Courses starting with J stay enrolled but are never evaluated (Course::scopeEvaluable).');

        return $report;
    }

    /**
     * SP3 enrolments of this session that CLiC no longer has.
     *
     * @param \Illuminate\Support\Collection<string, object>      $missing
     * @param array<string, array{matric: string, type: string}> $includedStudents
     * @param array<string, string>                              $leftStudents matric => CLiC status
     */
    private function droppedEnrolments(SectionReport $report, $missing, array $includedStudents, array $leftStudents): void
    {
        if ($missing->isEmpty()) {
            return;
        }

        $includedMatrics = [];
        foreach ($includedStudents as $s) {
            $includedMatrics[$s['matric']] = true;
        }

        $studentIds = $missing->pluck('student_id')->unique()->values()->all();
        $sessionIds = $missing->pluck('academic_sessions_id')->unique()->values()->all();

        // One query each, not one per row: "student|course|session" => rows.
        $chosen = $this->keyCounts('student_lecturer_assignments', $studentIds, $sessionIds);
        $rated  = $this->keyCounts('evaluation', $studentIds, $sessionIds);

        foreach ($missing as $key => $row) {
            [$matric, $course] = explode('|', $key, 2);
            $label = "{$matric} / {$course}";
            $id    = "{$row->student_id}|{$row->course_id}|{$row->academic_sessions_id}";

            if (! isset($includedMatrics[$matric]) && ! isset($leftStudents[$matric])) {
                $report->flagged($label, 'Student not in this fetch — enrolment kept', 'see the Student section for why');
                continue;
            }

            if (isset($rated[$id])) {
                $report->flagged($label, 'Not in CLiC any more, but already evaluated — kept', 'the evaluation counts');
                continue;
            }

            $reason  = isset($leftStudents[$matric]) ? "student left (CLiC: {$leftStudents[$matric]})" : 'dropped in CLiC';
            $choices = $chosen[$id] ?? 0;

            $report->removed($label, [
                'type'                     => $row->type_code,
                'reason'                   => $reason,
                'lecturer choices removed' => (string) $choices,
            ]);

            $this->plan['enrol_remove'][] = [
                'student_id'           => (int) $row->student_id,
                'course_id'            => (int) $row->course_id,
                'academic_sessions_id' => (int) $row->academic_sessions_id,
                'reason'               => $reason,
            ];
        }
    }

    /**
     * "student_id|course_id|academic_sessions_id" => number of rows in $table
     * for these students in these session rows.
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
                ->groupBy('student_id', 'course_id', 'academic_sessions_id')
                ->selectRaw('student_id, course_id, academic_sessions_id, COUNT(*) AS n')
                ->get()
                ->each(function ($r) use (&$counts) {
                    $counts["{$r->student_id}|{$r->course_id}|{$r->academic_sessions_id}"] = (int) $r->n;
                });
        }

        return $counts;
    }

    // ------------------------------------------------------------------
    // 8 · Lecturer (+ user account)
    // ------------------------------------------------------------------

    /**
     * Everyone teaching in this session. Office staff are never in the
     * teaching tags, so they never get an account.
     *
     * Faculty (spec + CLAUDE.md "faculty comes from the department"):
     *   lecturer has a department → faculty follows the department; a
     *       different CLiC faculty is only flagged;
     *   faculty_set_by = admin   → never overwritten; a difference is flagged;
     *   otherwise                → CLiC's faculty; with several, the one in
     *       academic_faculty_codes; still unclear → empty + flagged.
     *
     * @param  array<string, true> $newFacultyCodes faculties section 1 would add
     * @return array{0: SectionReport, 1: array<string, string>, 2: array<string, true>} report, CLiC user id => staff number (included), every staff number CLiC tags in the session (included or not)
     */
    private function lecturers(string $sessionCode, array $newFacultyCodes): array
    {
        $report    = new SectionReport('Lecturer');
        $ids       = array_map('strval', array_keys($this->clic->sessionLecturerIds($sessionCode)));
        $faculties = $ids === [] ? [] : $this->clic->userFacultyCodes($ids);

        $sp3Fac = DB::table('faculty')->pluck('faculty_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true])->all();

        $sp3 = DB::table('lecturers as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.users_id')
            ->leftJoin('faculty as f', 'f.faculty_id', '=', 'l.faculty_id')
            ->leftJoin('departments as d', 'd.department_id', '=', 'l.department_id')
            ->leftJoin('faculty as df', 'df.faculty_id', '=', 'd.faculty_id')
            ->get([
                'l.staff_number', 'l.users_id', 'l.faculty_set_by', 'l.faculty_flag',
                'u.name', 'u.email', 'f.faculty_code', 'df.faculty_code as department_faculty_code',
            ])
            ->keyBy(fn ($l) => StaffNumber::normalize($l->staff_number));

        // Lecturers SP3 already records as teaching in this session (for the
        // "my lecturer isn't listed" search on the selection screen).
        $teachingHere = DB::table('session_lecturers as sl')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'sl.lecturer_id')
            ->where('sl.session_code', $sessionCode)
            ->pluck('l.staff_number')
            ->mapWithKeys(fn ($s) => [StaffNumber::normalize($s) => true])
            ->all();

        $emailOwner = $this->emailOwners();
        $included   = [];
        $seen       = [];
        $tagged     = [];

        foreach ($ids === [] ? [] : $this->clic->staff($ids) as $row) {
            $staffNo = StaffNumber::normalize($row['staff_no']);
            $name    = (string) $row['full_name'];

            if ($staffNo === '') {
                $report->skipped('(blank)', 'No staff number in CLiC', $name);
                continue;
            }

            // Tagged to teach here, even if skipped below: never signed out (8b).
            $tagged[$staffNo] = true;

            if ($this->staffExcluded($staffNo)) {
                $report->skipped($staffNo, 'Excluded in config/evaluation.php', $name);
                continue;
            }

            if (self::code($row['is_active']) !== 'Y') {
                $report->skipped($staffNo, 'Inactive in CLiC', $name);
                continue;
            }

            if (isset($seen[$staffNo])) {
                $report->skipped($staffNo, 'Duplicate staff number in CLiC', $name);
                continue;
            }

            $seen[$staffNo] = true;
            $included[(string) $row['clic_user_id']] = $staffNo;

            [$clicFaculty, $unclearKind, $unclearDetail] = $this->lecturerFaculty(
                $faculties[(string) $row['clic_user_id']] ?? [], $sp3Fac, $newFacultyCodes,
            );

            if ($unclearKind !== null) {
                $report->flagged($staffNo, $unclearKind, $unclearDetail);
            }

            $existing = $sp3->get($staffNo);
            $email    = $this->usableEmail($report, $staffNo, $row['email'], $existing?->users_id, $emailOwner, $this->emailClaimedBy);

            // Decide whether the fetch may write the faculty, and what to flag.
            $writeFaculty = true;
            $flag         = null;

            if ($existing !== null && $existing->department_faculty_code !== null) {
                $writeFaculty = false;
                $deptFaculty  = self::code($existing->department_faculty_code);

                if ($clicFaculty !== null && $deptFaculty !== $clicFaculty) {
                    $flag = "Department is in {$deptFaculty}; CLiC says {$clicFaculty}";
                    $report->flagged($staffNo, 'Department in another faculty than CLiC', $flag);
                }
            } elseif ($existing !== null && $existing->faculty_set_by === 'admin') {
                $writeFaculty = false;

                if ($clicFaculty !== null && self::code($existing->faculty_code) !== $clicFaculty) {
                    $flag = 'Admin set ' . self::code($existing->faculty_code) . "; CLiC says {$clicFaculty}";
                    $report->flagged($staffNo, 'Admin-set faculty differs from CLiC', $flag);
                }
            }

            $planRow = [
                'session_code'  => $sessionCode,
                'staff'         => $staffNo,
                'name'          => $name,
                'email'         => $email,
                'faculty_code'  => $clicFaculty,
                'write_faculty' => $writeFaculty,
                'faculty_flag'  => $flag,
            ];

            if ($existing === null) {
                $report->added($staffNo, ['name' => $name, 'email' => $email, 'faculty' => $clicFaculty]);
                $this->plan['lecturer'][] = $planRow;
                continue;
            }

            $old = ['name' => $existing->name, 'email' => $existing->email, 'faculty_flag' => $existing->faculty_flag];
            $new = ['name' => $name, 'email' => $email, 'faculty_flag' => $flag];

            $old["teaching in {$sessionCode}"] = isset($teachingHere[$staffNo]) ? 'yes' : 'no';
            $new["teaching in {$sessionCode}"] = 'yes';

            if ($email === null) {
                unset($old['email'], $new['email']);
            }

            if ($writeFaculty && $clicFaculty !== null) {
                $old['faculty'] = self::code($existing->faculty_code);
                $new['faculty'] = $clicFaculty;
            }

            $diff = SectionReport::diff($old, $new);

            if ($diff === []) {
                $report->unchanged();
            } else {
                $report->updated($staffNo, $diff);
                $this->plan['lecturer'][] = $planRow;
            }
        }

        $report->note("Everyone tagged in CLiC to a course or a student group in {$sessionCode}. New lecturers get an account (role Lecturer) and sign in with staff number or email. Their department stays theirs to tag; the fetch never changes it.");

        return [$report, $included, $tagged];
    }

    // ------------------------------------------------------------------
    // 8b · Lecturer account (sign-in)
    // ------------------------------------------------------------------

    /**
     * Sign out SP3 lecturers CLiC marks inactive; switch back on those the
     * fetch signed out once CLiC has them active again. The rules are in
     * LecturerSignOut; this only reads both sides and reports.
     *
     * @param array<string, true> $tagged staff numbers CLiC tags to teach in this session (section 8)
     */
    private function lecturerAccounts(string $sessionCode, array $tagged): SectionReport
    {
        $report = new SectionReport('Lecturer account (sign-in)');

        $sp3 = DB::table('lecturers as l')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->orderBy('l.staff_number')
            ->get(['l.staff_number', 'l.users_id', 'u.name', 'u.role', 'u.deactivated_at', 'u.deactivated_reason']);

        $decision = LecturerSignOut::decide($this->clic->staffStatuses(), $sp3, $tagged, $sessionCode);

        foreach ($decision['deactivate'] as $r) {
            $report->updated(self::who($r), ['sign-in' => ['from' => 'active', 'to' => "signed out ({$r['reason']})"]]);
            $this->plan['lecturer_deactivate'][] = ['staff' => $r['staff'], 'reason' => $r['reason']];
        }

        foreach ($decision['reactivate'] as $r) {
            $report->updated(self::who($r), ['sign-in' => ['from' => 'signed out', 'to' => 'active']]);
            $this->plan['lecturer_reactivate'][] = ['staff' => $r['staff']];
        }

        foreach ($decision['flags'] as $f) {
            $report->flagged($f['staff'], $f['kind'], $f['detail']);
        }

        for ($i = 0; $i < $decision['unchanged']; $i++) {
            $report->unchanged();
        }

        $report->note('A lecturer CLiC marks inactive (left UIS) cannot sign in, and students can no longer find or pick them. Evaluations already made stay, and a student who already chose them can still evaluate them. Switched back on automatically when CLiC has them active again — but a sign-out made by an admin is never undone. Lecturers CLiC does not have, or still tags to teach this session, are only flagged.');

        return $report;
    }

    /**
     * CLiC faculty for one lecturer: [code|null, flag kind|null, flag detail].
     *
     * @param list<string>        $codes
     * @param array<string, true> $sp3Faculties
     * @param array<string, true> $newFaculties
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    private function lecturerFaculty(array $codes, array $sp3Faculties, array $newFaculties): array
    {
        $codes = array_values(array_unique(array_filter(
            array_map(self::code(...), $codes),
            fn ($c) => $c !== '' && ! isset($this->excludedFaculties[$c]),
        )));

        if ($codes === []) {
            return [null, 'No faculty in CLiC', ''];
        }

        $code = $codes[0];

        if (count($codes) > 1) {
            $academic = array_values(array_filter($codes, fn ($c) => isset($this->academicFaculties[$c])));

            if (count($academic) !== 1) {
                return [null, 'Faculty unclear in CLiC', implode(', ', $codes)];
            }

            $code = $academic[0];
        }

        if (! isset($sp3Faculties[$code]) && ! isset($newFaculties[$code])) {
            return [null, 'Unknown faculty', $code];
        }

        return [$code, null, ''];
    }

    private function staffExcluded(string $staffNo): bool
    {
        foreach ($this->excludedStaffPrefixes as $prefix) {
            if (str_starts_with($staffNo, $prefix)) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // 9 · Lecturer pool
    // ------------------------------------------------------------------

    /**
     * teaching_assignments for this session, from lecturer_course_groups only.
     * Never removes a pool row: an admin-added one, or one students already
     * picked from, stays even if CLiC drops the tag (it is flagged instead).
     *
     * @param array<string, string> $includedLecturers  CLiC user id => staff number (section 8)
     * @param array<string, string> $includedProgrammes programme code => type code (section 2)
     * @param array<string, int>    $sessionTypes       type code => students (section 3/6)
     * @param array<string, true>   $newCourses         course codes section 4 would add
     */
    private function pool(string $sessionCode, array $includedLecturers, array $includedProgrammes, array $sessionTypes, array $newCourses): SectionReport
    {
        $report     = new SectionReport('Lecturer pool');
        $sp3Courses = DB::table('courses')->pluck('course_code')
            ->mapWithKeys(fn ($c) => [self::code($c) => true]);

        $clic = []; // "STAFF|COURSE|TYPE" => true

        foreach ($this->clic->sessionPool($sessionCode) as $row) {
            $course = self::code($row['course_code']);
            $staff  = $includedLecturers[(string) $row['clic_user_id']] ?? null;
            $type   = $includedProgrammes[self::code($row['programme_code'])] ?? null;
            $label  = ($staff ?? '?') . " / {$course}";

            if ($course === '' || str_starts_with($course, 'J')) {
                $report->skipped($label, 'Not evaluated (J course)');
                continue;
            }

            if ($staff === null) {
                $report->skipped($label, 'Lecturer not included', 'see the Lecturer section');
                continue;
            }

            if ($type === null) {
                $report->skipped($label, 'Group programme not included', self::code($row['programme_code']));
                continue;
            }

            if (! isset($sessionTypes[$type])) {
                $report->skipped($label, 'No session row for this programme type', "{$sessionCode} / {$type} has no students");
                continue;
            }

            if (! isset($sp3Courses[$course]) && ! isset($newCourses[$course])) {
                $report->skipped($label, 'Unknown course', 'not in any in-scope study plan');
                continue;
            }

            $clic["{$staff}|{$course}|{$type}"] = true;
        }

        $sp3 = DB::table('teaching_assignments as ta')
            ->join('academic_sessions as a', 'a.academic_sessions_id', '=', 'ta.academic_sessions_id')
            ->join('lecturers as l', 'l.lecturer_id', '=', 'ta.lecturer_id')
            ->join('courses as c', 'c.course_id', '=', 'ta.course_id')
            ->leftJoin('programme_types as t', 't.id', '=', 'a.programme_type_id')
            ->where('a.session_code', $sessionCode)
            ->get(['l.staff_number', 'c.course_code', 't.code as type_code'])
            ->mapWithKeys(fn ($r) => [StaffNumber::normalize($r->staff_number) . '|' . self::code($r->course_code) . '|' . $r->type_code => true])
            ->all();

        foreach (array_keys($clic) as $key) {
            if (isset($sp3[$key])) {
                $report->unchanged();
                continue;
            }

            [$staff, $course, $type] = explode('|', $key, 3);
            $report->added("{$staff} / {$course}", ['session' => "{$sessionCode} / {$type}"]);
            $this->plan['pool_add'][] = ['staff' => $staff, 'course_code' => $course, 'session_code' => $sessionCode, 'type' => $type];
        }

        foreach (array_keys(array_diff_key($sp3, $clic)) as $key) {
            [$staff, $course, $type] = explode('|', $key, 3);
            $report->flagged("{$staff} / {$course}", 'In SP3 but not tagged in CLiC — kept', "{$sessionCode} / {$type}");
        }

        $report->note('Taken only from CLiC lecturer_course_groups. For a course with no CLiC lecturer, the admin can add one, and students can find their lecturer with the search on the selection screen.');

        return $report;
    }

    /** @return array<string, int> SP3 email => users.id */
    private function emailOwners(): array
    {
        return DB::table('users')
            ->whereNotNull('email')->where('email', '<>', '')
            ->pluck('id', 'email')
            ->mapWithKeys(fn ($id, $email) => [strtolower(trim($email)) => (int) $id])
            ->all();
    }

    /**
     * The CLiC email if SP3 can store it for this student, else null + a flag.
     * Never takes an email that already belongs to another SP3 account.
     *
     * @param array<string, int>    $emailOwner     email => users.id (SP3 today)
     * @param array<string, string> $emailClaimedBy email => matric (earlier in this fetch)
     */
    private function usableEmail(
        SectionReport $report,
        string $matric,
        ?string $raw,
        int|string|null $ownUserId,
        array $emailOwner,
        array &$emailClaimedBy,
    ): ?string {
        $email = strtolower(trim((string) $raw));

        if ($email === '') {
            $report->flagged($matric, 'No email in CLiC', 'can still sign in with matric / staff number');

            return null;
        }

        if (strlen($email) > 191 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $report->flagged($matric, 'Invalid email in CLiC', $email);

            return null;
        }

        $owner = $emailOwner[$email] ?? null;

        if ($owner !== null && $owner !== (int) $ownUserId) {
            $report->flagged($matric, 'Email used by another SP3 account', $email);

            return null;
        }

        if (isset($emailClaimedBy[$email])) {
            $report->flagged($matric, 'Same email as another CLiC student', "{$email} (also {$emailClaimedBy[$email]})");

            return null;
        }

        $emailClaimedBy[$email] = $matric;

        return $email;
    }

    // ------------------------------------------------------------------

    private function resetPlan(): void
    {
        $this->emailClaimedBy = [];

        $this->plan = ['faculty' => [], 'programme' => [], 'academic_session' => [], 'course' => [], 'course_programme' => [],
            'student' => [], 'deactivate' => [], 'reactivate' => [], 'enrol_add' => [], 'enrol_remove' => [],
            'lecturer' => [], 'lecturer_deactivate' => [], 'lecturer_reactivate' => [], 'pool_add' => []];
    }

    /** "1200 · NAME" — the admin checks sign-outs by name, not staff number alone. */
    private static function who(array $r): string
    {
        return trim($r['staff'] . ' · ' . ($r['name'] ?? ''), ' ·');
    }

    private static function code(?string $value): string
    {
        return strtoupper(trim((string) $value));
    }

    /** "SESI II 2026/2027" → "2026/2027" */
    private static function academicYear(?string $name): ?string
    {
        return preg_match('/\d{4}\/\d{4}/', (string) $name, $m) ? $m[0] : null;
    }
}
