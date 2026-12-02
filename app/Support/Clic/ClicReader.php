<?php

namespace App\Support\Clic;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every query SP3 runs against CLiC (db_clic). READ ONLY.
 *
 * Rules (same as the upstream aggregator's ClicSource):
 *  - Query builder only; every value is a bound parameter, never string-built.
 *  - Select only the columns SP3 needs. CLiC's users and student_profile
 *    tables hold passwords, IC numbers, bank details — never select *.
 *  - CLiC has no foreign keys; each join below follows a column that was
 *    checked by hand against real data.
 *  - Programme / course names come from the NEWEST row of program_details /
 *    course_details (they are versioned).
 *
 * Returns plain arrays with trimmed strings, so nothing outside this class
 * touches a CLiC query result directly.
 */
final class ClicReader
{
    public const CONNECTION = 'clic';

    /**
     * @param list<string> $levels program_levels.name values in scope
     */
    public function __construct(private readonly array $levels)
    {
        if ($levels === []) {
            // Without a level filter every postgraduate course and programme
            // would come back too.
            throw new InvalidArgumentException('config/evaluation.php clic_levels is empty.');
        }
    }

    public static function fromConfig(): self
    {
        return new self(array_values(config('evaluation.clic_levels', [])));
    }

    /** Host and username set in .env. CI leaves them empty to switch the feature off. */
    public static function isConfigured(): bool
    {
        return filled(config('database.connections.' . self::CONNECTION . '.host'))
            && filled(config('database.connections.' . self::CONNECTION . '.username'));
    }

    // ------------------------------------------------------------------
    // Sessions
    // ------------------------------------------------------------------

    /**
     * Sessions CLiC has open (status Y) — the only codes the fetch page offers.
     *
     * @return list<array{code: string, name: string}>
     */
    public function activeSessions(): array
    {
        return $this->rows(
            $this->db()->table('adm_sessions')
                ->where('status', 'Y')
                ->orderBy('code')
                ->select(['code', 'name'])
        );
    }

    /**
     * One session by code. `session` is the term number (1, 2, 3).
     *
     * @return array{code: string, name: string, term: ?string, status: ?string}|null
     */
    public function session(string $code): ?array
    {
        $rows = $this->rows(
            $this->db()->table('adm_sessions')
                ->where('code', $code)
                ->select(['code', 'name', 'session as term', 'status'])
                ->limit(1)
        );

        return $rows[0] ?? null;
    }

    // ------------------------------------------------------------------
    // Section 1 — faculties
    // ------------------------------------------------------------------

    /**
     * Every faculty, academic or not: a lecturer's faculty can be PA / BHEP.
     *
     * @return list<array{faculty_code: ?string, faculty_name: ?string}>
     */
    public function faculties(): array
    {
        return $this->rows(
            $this->db()->table('faculties')
                ->orderBy('code')
                // Malay name, as SP3 already uses; English only when there is none.
                ->select(['code as faculty_code', DB::raw("COALESCE(NULLIF(TRIM(name_bm), ''), name) AS faculty_name")])
        );
    }

    // ------------------------------------------------------------------
    // Section 2 — programmes
    // ------------------------------------------------------------------

    /**
     * Active programmes of EVERY level, one row per programme + study mode.
     *
     * Not filtered by level on purpose: the preview lists out-of-scope
     * programmes (Master, PhD, Diploma Pascasiswazah) with their reason
     * instead of silently dropping them. Left joins for the same reason:
     * a programme with no study plan or no faculty is reported, not lost.
     *
     * @return list<array{programme_code: ?string, programme_name: ?string, faculty_code: ?string, level: ?string, study_mode: ?string}>
     */
    public function programmes(): array
    {
        $query = $this->db()->table('programs as p')
            ->join('program_details as pd', 'pd.program_id', '=', 'p.id')
            ->whereRaw('pd.version = (SELECT MAX(x.version) FROM program_details x WHERE x.program_id = p.id)')
            ->join('program_levels as pl', 'pl.id', '=', 'pd.program_level_id')
            ->leftJoin('faculties as f', 'f.id', '=', 'pd.faculty_id')
            ->leftJoin('studyplans as sp', 'sp.program_id', '=', 'p.id')
            ->leftJoin('sp_studymodes as sm', 'sm.id', '=', 'sp.studymode_id')
            ->where('p.is_active', 'Y')
            ->distinct()
            ->select([
                'p.code as programme_code',
                DB::raw("COALESCE(NULLIF(TRIM(pd.name_bm), ''), pd.name) AS programme_name"),
                'f.code as faculty_code',
                'pl.name as level',
                'sm.code as study_mode',
            ])
            ->orderBy('p.code')
            ->orderBy('sm.code');

        return $this->rows($query);
    }

    // ------------------------------------------------------------------
    // Sections 4 and 5 — courses, course ↔ programme
    // ------------------------------------------------------------------

    /**
     * Courses in the study plans of in-scope programmes, newest name.
     *
     * @return list<array{course_code: ?string, course_name: ?string}>
     */
    public function courses(): array
    {
        $query = $this->inScopeStudyplanCourses()
            ->join('course_details as cd', 'cd.course_id', '=', 'c.id')
            ->whereRaw('cd.version = (SELECT MAX(x.version) FROM course_details x WHERE x.course_id = c.id)')
            ->distinct()
            ->select(['c.code as course_code', 'cd.name as course_name'])
            ->orderBy('c.code');

        return $this->rows($query);
    }

    /**
     * Which in-scope programme's study plan contains which course.
     *
     * @return list<array{course_code: ?string, programme_code: ?string}>
     */
    public function courseProgrammes(): array
    {
        $query = $this->inScopeStudyplanCourses()
            ->distinct()
            ->select(['c.code as course_code', 'p.code as programme_code'])
            ->orderBy('c.code')
            ->orderBy('p.code');

        return $this->rows($query);
    }

    // ------------------------------------------------------------------
    // Section 6 — students
    // ------------------------------------------------------------------

    /**
     * In-scope students of EVERY academic status, with that status: the
     * preview includes the studying ones and deactivates the ones who left
     * (QUIT, DEFERRED, GRADUATED…) — so it must see them.
     *
     * PDPA: student_profile also holds IC number, religion, bank details —
     * only `name` is selected from it.
     *
     * A student who changed programme has one academic record per programme.
     * Rows come ordered by matric, then record id, so the caller keeps the
     * LAST row per matric = the newest record (same rule as the aggregator).
     *
     * @return list<array{clic_student_id: ?string, matric_no: ?string, full_name: ?string, email: ?string, programme_code: ?string, academic_status: ?string}>
     */
    public function students(): array
    {
        $query = $this->db()->table('student_academic_infos as sai')
            ->join('students as s', 's.id', '=', 'sai.student_id')
            ->join('student_profile as pr', 'pr.id', '=', 's.profile_id')
            ->join('program_details as pd', 'pd.id', '=', 'sai.programdetail_id')
            ->join('program_levels as pl', 'pl.id', '=', 'pd.program_level_id')
            ->join('programs as p', 'p.id', '=', 'pd.program_id')
            ->join('student_statuses as ss', 'ss.id', '=', 's.status_id')
            ->whereIn('pl.name', $this->levels)
            ->where('ss.category', 'academic')
            ->select([
                's.id as clic_student_id',
                's.matric_no',
                'pr.name as full_name',
                's.email',
                'p.code as programme_code',
                'ss.name as academic_status',
            ])
            ->orderBy('s.matric_no')
            ->orderBy('sai.id');

        return $this->rows($query);
    }

    /**
     * CLiC student ids with at least one REGISTERED course in their CURRENT
     * progress semester. Course registrations carry no session; "current
     * semester" is how the spec ties them to the session being fetched.
     *
     * One pass over the registrations instead of a sub-query per student:
     * CLiC has no foreign keys, so its indexes can't be relied on.
     *
     * @return array<string, true>
     */
    public function studentIdsWithCurrentCourses(): array
    {
        $query = $this->currentRegistrationsQuery()
            ->distinct()
            ->select(['reg.student_id']);

        return $this->idSet($query, 'student_id');
    }

    // ------------------------------------------------------------------
    // Section 7 — each student's courses this semester
    // ------------------------------------------------------------------

    /**
     * Every REGISTERED course in a student's CURRENT semester, for ALL
     * students. The caller keeps only the students section 6 included.
     *
     * @return list<array{clic_student_id: ?string, course_code: ?string}>
     */
    public function currentRegistrations(): array
    {
        $query = $this->currentRegistrationsQuery()
            ->join('studyplan_courses as spc', 'spc.id', '=', 'reg.studyplan_courses_id')
            ->join('courses as c', 'c.id', '=', 'spc.course_id')
            ->distinct()
            ->select(['reg.student_id as clic_student_id', 'c.code as course_code'])
            ->orderBy('reg.student_id')
            ->orderBy('c.code');

        return $this->rows($query);
    }

    /**
     * Course registrations with status REGISTERED, in the student's progress
     * semester whose status is CURRENT. Registrations carry no session of
     * their own; "current semester" is how they are tied to the session
     * being fetched (with the 262-group check in section 6 on top).
     */
    private function currentRegistrationsQuery(): Builder
    {
        return $this->db()->table('student_course_registered as reg')
            ->join('student_statuses as rst', function ($join) {
                $join->on('rst.id', '=', 'reg.status_id')
                    ->where('rst.category', 'course_register')
                    ->where('rst.name', 'REGISTERED');
            })
            ->join('student_academic_progress as sap', function ($join) {
                $join->on('sap.student_id', '=', 'reg.student_id')
                    ->on('sap.semester_id', '=', 'reg.semester_id');
            })
            ->join('student_statuses as pst', function ($join) {
                $join->on('pst.id', '=', 'sap.status_id')
                    ->where('pst.category', 'progress')
                    ->where('pst.name', 'CURRENT');
            });
    }

    /**
     * CLiC student ids that belong to at least one student group of this
     * session. A "CURRENT" student with no group in the session is either
     * not grouped yet or a stale record (deferred / quit, semester never
     * closed) — the fetch lists them instead of enrolling them.
     *
     * @return array<string, true>
     */
    public function studentIdsInSessionGroups(string $sessionCode): array
    {
        $query = $this->db()->table('student_group_members as gm')
            ->join('student_groups as g', 'g.id', '=', 'gm.student_group_id')
            ->join('adm_sessions as s', 's.id', '=', 'g.session_id')
            ->where('s.code', $sessionCode)
            ->distinct()
            ->select(['gm.student_id']);

        return $this->idSet($query, 'student_id');
    }

    // ------------------------------------------------------------------
    // Section 8 — lecturers (everyone teaching in the session)
    // ------------------------------------------------------------------

    /**
     * CLiC user ids of everyone teaching in this session: tagged to a course
     * for a group (lecturer_course_groups) OR tagged to a group at all
     * (student_group_lecturers). Office staff appear in neither, so they
     * never get an SP3 account.
     *
     * @return array<string, true>
     */
    public function sessionLecturerIds(string $sessionCode): array
    {
        $byCourse = $this->db()->table('lecturer_course_groups as lcg')
            ->join('adm_sessions as s', 's.id', '=', 'lcg.session_id')
            ->where('s.code', $sessionCode)
            ->distinct()
            ->select(['lcg.lecturer_id']);

        $byGroup = $this->db()->table('student_group_lecturers as sgl')
            ->join('student_groups as g', 'g.id', '=', 'sgl.student_group_id')
            ->join('adm_sessions as s', 's.id', '=', 'g.session_id')
            ->where('s.code', $sessionCode)
            ->distinct()
            ->select(['sgl.lecturer_id']);

        return $this->idSet($byCourse, 'lecturer_id') + $this->idSet($byGroup, 'lecturer_id');
    }

    /**
     * Those users. SECURITY / PDPA: CLiC users also holds password,
     * remember_token, last login IP… — only these columns are ever selected.
     *
     * @param  list<string> $userIds
     * @return list<array{clic_user_id: ?string, staff_no: ?string, full_name: ?string, email: ?string, is_active: ?string}>
     */
    public function staff(array $userIds): array
    {
        $out = [];

        foreach (array_chunk($userIds, 1000) as $chunk) {
            $out = array_merge($out, $this->rows(
                $this->db()->table('users')
                    ->whereIn('id', $chunk)
                    ->select(['id as clic_user_id', 'staff_no', 'name as full_name', 'email', 'isActive as is_active'])
                    ->orderBy('staff_no')
            ));
        }

        return $out;
    }

    /**
     * Every CLiC staff member's staff number and isActive — for signing out
     * SP3 lecturers who left (LecturerSignOut). A lecturer who left is
     * tagged to nothing, so staff() never sees them.
     *
     * SECURITY / PDPA: only these two columns; ~500 rows. CLiC has no
     * column that marks a lecturer (lecturer_code is empty for everyone,
     * checked 2 Dec 2026), so matching to SP3 lecturers happens in PHP.
     *
     * @return list<array{staff_no: ?string, is_active: ?string}>
     */
    public function staffStatuses(): array
    {
        return $this->rows(
            $this->db()->table('users')
                ->whereNotNull('staff_no')
                ->select(['staff_no', 'isActive as is_active'])
                ->orderBy('staff_no')
        );
    }

    /**
     * Faculty codes per CLiC user (a lecturer can have an academic faculty
     * plus PA / BHEP).
     *
     * ⚠ user_faculties columns (user_id, faculty_id) are taken from earlier
     *   manual CLiC work, not from the aggregator — check with
     *   SHOW COLUMNS FROM user_faculties if this query fails.
     *
     * @param  list<string> $userIds
     * @return array<string, list<string>> CLiC user id => faculty codes
     */
    public function userFacultyCodes(array $userIds): array
    {
        $map = [];

        foreach (array_chunk($userIds, 1000) as $chunk) {
            $rows = $this->rows(
                $this->db()->table('user_faculties as uf')
                    ->join('faculties as f', 'f.id', '=', 'uf.faculty_id')
                    ->whereIn('uf.user_id', $chunk)
                    ->distinct()
                    ->select(['uf.user_id', 'f.code as faculty_code'])
                    ->orderBy('f.code')
            );

            foreach ($rows as $r) {
                if ($r['user_id'] !== null && $r['faculty_code'] !== null) {
                    $map[$r['user_id']][] = $r['faculty_code'];
                }
            }
        }

        return $map;
    }

    // ------------------------------------------------------------------
    // Section 9 — lecturer pool
    // ------------------------------------------------------------------

    /**
     * Who teaches which course to which programme's group this session —
     * lecturer_course_groups ONLY. The group's programme decides the SP3
     * session row (262 / ASASI-FT vs 262 / DD-FT).
     *
     * Not student_group_lecturers × course_lecturers: that guess can pair a
     * lecturer with a course they don't teach (lecturer 1610), and a wrong
     * pool row would let students pick the wrong person.
     *
     * @return list<array{clic_user_id: ?string, course_code: ?string, programme_code: ?string}>
     */
    public function sessionPool(string $sessionCode): array
    {
        $query = $this->db()->table('lecturer_course_groups as lcg')
            ->join('adm_sessions as s', 's.id', '=', 'lcg.session_id')
            ->join('courses as c', 'c.id', '=', 'lcg.course_id')
            ->join('student_groups as g', 'g.id', '=', 'lcg.student_group_id')
            ->join('programs as p', 'p.id', '=', 'g.program_id')
            ->where('s.code', $sessionCode)
            ->distinct()
            ->select(['lcg.lecturer_id as clic_user_id', 'c.code as course_code', 'p.code as programme_code'])
            ->orderBy('c.code')
            ->orderBy('lcg.lecturer_id');

        return $this->rows($query);
    }

    /** studyplan_courses limited to active programmes whose newest level is in scope. */
    private function inScopeStudyplanCourses(): Builder
    {
        return $this->db()->table('studyplan_courses as spc')
            ->join('courses as c', 'c.id', '=', 'spc.course_id')
            ->join('studyplans as sp', 'sp.id', '=', 'spc.studyplan_id')
            ->join('programs as p', 'p.id', '=', 'sp.program_id')
            ->join('program_details as pd', 'pd.program_id', '=', 'p.id')
            ->whereRaw('pd.version = (SELECT MAX(x.version) FROM program_details x WHERE x.program_id = p.id)')
            ->join('program_levels as pl', 'pl.id', '=', 'pd.program_level_id')
            ->where('p.is_active', 'Y')
            ->whereIn('pl.name', $this->levels);
    }

    // ------------------------------------------------------------------

    /**
     * Run the query and return plain arrays: strings trimmed, '' → null.
     *
     * @return list<array<string, ?string>>
     */
    private function rows(Builder $query): array
    {
        $out = [];

        foreach ($query->cursor() as $record) {
            $row = [];

            foreach ((array) $record as $column => $value) {
                $value        = $value === null ? null : trim((string) $value);
                $row[$column] = $value === '' ? null : $value;
            }

            $out[] = $row;
        }

        return $out;
    }

    /**
     * One column of ids as a set, for fast "is this student in it" checks.
     *
     * @return array<string, true>
     */
    private function idSet(Builder $query, string $column): array
    {
        $set = [];

        foreach ($query->cursor() as $record) {
            $id = $record->{$column} ?? null;

            if ($id !== null && $id !== '') {
                $set[(string) $id] = true;
            }
        }

        return $set;
    }

    private function db(): Connection
    {
        return DB::connection(self::CONNECTION);
    }
}
