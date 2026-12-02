<?php

namespace App\Support\Clic;

use App\Models\Student;
use App\Models\User;
use App\Support\MatricNumber;
use App\Support\StaffNumber;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Writes CLiC students and enrolment into SP3: "Apply students & enrolment".
 *
 *   students        new → user (role Student, no password) + student row;
 *                   existing → name, email (only when CLiC's is usable),
 *                   programme
 *   sign-in         deactivate students who left; switch returners back on
 *   enrolment       add this semester's courses; remove dropped ones —
 *                   with their unused lecturer choices, each logged
 *   lecturers       new → user (role Lecturer, no password) + lecturer row;
 *                   existing → name, email, faculty (only when allowed)
 *   lecturer sign-in sign out lecturers CLiC marks inactive; switch back on
 *                   only the ones the fetch signed out (LecturerSignOut)
 *   lecturer pool   teaching_assignments for this session, source 'clic' (or 'ecampus');
 *                   never removed here
 *
 * Used by the CLiC fetch and by the e-Campus CSV import ($source). The
 * source labels the pool rows it adds and the reason in each removal log.
 * lecturers.faculty_set_by stays 'clic' for both: the column (enum clic |
 * admin) only records "set by an import, not by an admin".
 *
 * Rules:
 *  - Fields mapped explicitly; role only via forceFill (CLAUDE.md).
 *  - An evaluation is NEVER deleted. A dropped course with an evaluation is
 *    kept — re-checked here, inside the transaction, not only in the preview.
 *  - One transaction: all of it or none of it.
 */
final class StudentEnrolmentWriter
{
    private const CHUNK = 500;

    /** source => prefix of the reason written to student_lecturer_assignment_logs */
    private const SOURCES = [
        'clic'    => 'CLiC fetch: ',
        'ecampus' => 'e-Campus CSV: ',
    ];

    public function __construct(private readonly string $source = 'clic')
    {
        if (! isset(self::SOURCES[$source])) {
            throw new InvalidArgumentException("Unknown source {$source}.");
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>> $plan ClicPreview::plan()
     * @return array{students_added: int, students_updated: int, deactivated: int, reactivated: int, enrolments_added: int, enrolments_removed: int, enrolments_kept: int, choices_removed: int, lecturers_added: int, lecturers_updated: int, lecturers_deactivated: int, lecturers_reactivated: int, pool_added: int}
     */
    public function apply(array $plan): array
    {
        return DB::transaction(function () use ($plan) {
            [$added, $updated] = $this->students($plan['student'] ?? []);
            $deactivated       = $this->signIn($plan['deactivate'] ?? [], true);
            $reactivated       = $this->signIn($plan['reactivate'] ?? [], false);
            $enrolled          = $this->addEnrolments($plan['enrol_add'] ?? []);
            [$removed, $kept, $choices] = $this->removeEnrolments($plan['enrol_remove'] ?? []);
            [$lecAdded, $lecUpdated]    = $this->lecturers($plan['lecturer'] ?? []);
            $lecDeactivated             = $this->lecturerSignIn($plan['lecturer_deactivate'] ?? [], true);
            $lecReactivated             = $this->lecturerSignIn($plan['lecturer_reactivate'] ?? [], false);
            $poolAdded                  = $this->pool($plan['pool_add'] ?? []);

            return [
                'students_added'     => $added,
                'students_updated'   => $updated,
                'deactivated'        => $deactivated,
                'reactivated'        => $reactivated,
                'enrolments_added'   => $enrolled,
                'enrolments_removed' => $removed,
                'enrolments_kept'    => $kept,
                'choices_removed'    => $choices,
                'lecturers_added'    => $lecAdded,
                'lecturers_updated'  => $lecUpdated,
                'lecturers_deactivated' => $lecDeactivated,
                'lecturers_reactivated' => $lecReactivated,
                'pool_added'         => $poolAdded,
            ];
        });
    }

    // ------------------------------------------------------------------

    /**
     * @param  list<array{matric: string, name: ?string, email: ?string, programme_code: string}> $rows
     * @return array{0: int, 1: int} added, updated
     */
    private function students(array $rows): array
    {
        if ($rows === []) {
            return [0, 0];
        }

        $programmeIds = $this->ids('programmes', 'programme_code', 'programme_id');
        $existing     = $this->studentsByMatric();
        $added = $updated = 0;

        foreach ($rows as $r) {
            $matric      = MatricNumber::normalize($r['matric']);
            $programmeId = $programmeIds[strtoupper(trim($r['programme_code']))] ?? null;

            if ($programmeId === null) {
                throw new RuntimeException("Student {$matric}: programme {$r['programme_code']} is not in SP3. Apply reference data first.");
            }

            $student = $existing[$matric] ?? null;

            if ($student === null) {
                $user = $this->newUser($r, 'Student');

                Student::create([
                    'users_id'      => $user->id,
                    'matric_number' => $matric,
                    'programme_id'  => $programmeId,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                $added++;
                continue;
            }

            $user = $student->users_id ? User::find($student->users_id) : null;

            if ($user === null) {
                // A student row with no account (old CSV data): give it one.
                $user = $this->newUser($r, 'Student');
            } else {
                $user->name = $r['name'];

                // A missing / unusable CLiC email never wipes the one SP3 has.
                if (filled($r['email'])) {
                    $user->email = $r['email'];
                }

                $user->save();
            }

            DB::table('student')->where('student_id', $student->student_id)->update([
                'users_id'     => $user->id,
                'programme_id' => $programmeId,
                'updated_at'   => now(),
            ]);

            $updated++;
        }

        return [$added, $updated];
    }

    /**
     * A new account. No password: the first sign-in goes through the
     * emailed-code flow. role only via forceFill (never mass-assignable).
     *
     * @param array{name: ?string, email: ?string} $r
     */
    private function newUser(array $r, string $role): User
    {
        $user = new User();

        $user->forceFill([
            'name'  => $r['name'],
            'email' => $r['email'] ?? null,
            'role'  => $role,
        ])->save();

        return $user;
    }

    /**
     * @param list<array{matric: string, reason?: string}> $rows
     */
    private function signIn(array $rows, bool $deactivate): int
    {
        if ($rows === []) {
            return 0;
        }

        $students = $this->studentsByMatric();
        $count    = 0;

        foreach ($rows as $r) {
            $userId = $students[MatricNumber::normalize($r['matric'])]->users_id ?? null;

            if ($userId === null) {
                continue;
            }

            $count += DB::table('users')->where('id', $userId)->update([
                'deactivated_at'     => $deactivate ? now() : null,
                'deactivated_reason' => $deactivate ? mb_substr((string) ($r['reason'] ?? ''), 0, 100) : null,
                'updated_at'         => now(),
            ]);
        }

        return $count;
    }

    /**
     * Sign lecturers out / back in. Re-checked here, inside the transaction,
     * whatever the plan says: only role Lecturer; sign out only someone who
     * can sign in now; switch back on only a sign-out the fetch made
     * (LecturerSignOut::signedOutByFetch) — never an admin's.
     *
     * @param list<array{staff: string, reason?: string}> $rows
     */
    private function lecturerSignIn(array $rows, bool $deactivate): int
    {
        if ($rows === []) {
            return 0;
        }

        $users = DB::table('lecturers as l')
            ->join('users as u', 'u.id', '=', 'l.users_id')
            ->where('u.role', 'Lecturer')
            ->get(['l.staff_number', 'u.id', 'u.deactivated_at', 'u.deactivated_reason'])
            ->keyBy(fn ($r) => StaffNumber::normalize($r->staff_number));

        $count = 0;

        foreach ($rows as $r) {
            $user = $users->get(StaffNumber::normalize($r['staff']));

            if ($user === null) {
                continue;
            }

            if ($deactivate && $user->deactivated_at === null) {
                $count += DB::table('users')->where('id', $user->id)->update([
                    'deactivated_at'     => now(),
                    'deactivated_reason' => mb_substr((string) ($r['reason'] ?? LecturerSignOut::REASON), 0, 100),
                    'updated_at'         => now(),
                ]);
            }

            if (! $deactivate && $user->deactivated_at !== null && LecturerSignOut::signedOutByFetch($user->deactivated_reason)) {
                $count += DB::table('users')->where('id', $user->id)->update([
                    'deactivated_at'     => null,
                    'deactivated_reason' => null,
                    'updated_at'         => now(),
                ]);
            }
        }

        return $count;
    }

    /**
     * @param list<array{matric: string, course_code: string, session_code: string, type: string}> $rows
     */
    private function addEnrolments(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        // After students(), so students added in this apply have ids.
        $students = $this->studentsByMatric();
        $courses  = $this->ids('courses', 'course_code', 'course_id');
        $sessions = $this->sessionIds();

        $values = [];

        foreach ($rows as $r) {
            $studentId = $students[MatricNumber::normalize($r['matric'])]->student_id ?? null;
            $courseId  = $courses[strtoupper(trim($r['course_code']))] ?? null;
            $sessionId = $sessions["{$r['session_code']}|{$r['type']}"] ?? null;

            if ($studentId === null || $courseId === null || $sessionId === null) {
                throw new RuntimeException("Enrolment {$r['matric']} / {$r['course_code']}: student, course or session {$r['session_code']} / {$r['type']} is not in SP3. Apply reference data first.");
            }

            $values[] = ['student_id' => $studentId, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId];
        }

        $written = 0;

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            $written += DB::table('subject_enrollment')->insertOrIgnore($chunk);
        }

        return $written;
    }

    /**
     * @param  list<array{student_id: int, course_id: int, academic_sessions_id: int, reason: string}> $rows
     * @return array{0: int, 1: int, 2: int} enrolments removed, kept (evaluated), lecturer choices removed
     */
    private function removeEnrolments(array $rows): array
    {
        $removed = $kept = $choices = 0;

        foreach ($rows as $r) {
            $where = [
                'student_id'           => $r['student_id'],
                'course_id'            => $r['course_id'],
                'academic_sessions_id' => $r['academic_sessions_id'],
            ];

            // Re-checked here: an evaluation may have been submitted after
            // the preview. Evaluations are never deleted.
            if (DB::table('evaluation')->where($where)->exists()) {
                $kept++;
                continue;
            }

            $lecturerIds = DB::table('student_lecturer_assignments')->where($where)->pluck('lecturer_id');

            foreach ($lecturerIds as $lecturerId) {
                DB::table('student_lecturer_assignment_logs')->insert($where + [
                    'lecturer_id' => $lecturerId,
                    'action'      => 'remove',
                    'users_id'    => null, // the import, not a person
                    'reason'      => mb_substr(self::SOURCES[$this->source] . $r['reason'], 0, 100),
                    'created_at'  => now(),
                ]);
            }

            $choices += DB::table('student_lecturer_assignments')->where($where)->delete();
            $removed += DB::table('subject_enrollment')->where($where)->delete();
        }

        return [$removed, $kept, $choices];
    }

    /**
     * @param  list<array{session_code?: string, staff: string, name: ?string, email: ?string, faculty_code: ?string, write_faculty: bool, faculty_flag: ?string}> $rows
     * @return array{0: int, 1: int} added, updated
     */
    private function lecturers(array $rows): array
    {
        if ($rows === []) {
            return [0, 0];
        }

        $facultyIds = $this->ids('faculty', 'faculty_code', 'faculty_id');
        $existing   = DB::table('lecturers')
            ->whereNotNull('staff_number')
            ->get(['lecturer_id', 'users_id', 'staff_number'])
            ->keyBy(fn ($l) => StaffNumber::normalize($l->staff_number))
            ->all();

        $added = $updated = 0;

        foreach ($rows as $r) {
            $staff     = StaffNumber::normalize($r['staff']);
            $facultyId = $r['faculty_code'] !== null ? ($facultyIds[strtoupper(trim($r['faculty_code']))] ?? null) : null;

            if ($r['faculty_code'] !== null && $facultyId === null) {
                throw new RuntimeException("Lecturer {$staff}: faculty {$r['faculty_code']} is not in SP3. Apply reference data first.");
            }

            $lecturer = $existing[$staff] ?? null;

            if ($lecturer === null) {
                $user = $this->newUser($r, 'Lecturer');

                DB::table('lecturers')->insert([
                    'staff_number'   => $staff,
                    'users_id'       => $user->id,
                    'faculty_id'     => $facultyId,
                    'faculty_set_by' => $facultyId !== null ? 'clic' : null,
                    'faculty_flag'   => $r['faculty_flag'],
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                $added++;
                continue;
            }

            $user = $lecturer->users_id ? User::find($lecturer->users_id) : null;

            if ($user === null) {
                $user = $this->newUser($r, 'Lecturer');
            } else {
                $user->name = $r['name'];

                if (filled($r['email'])) {
                    $user->email = $r['email'];
                }

                $user->save();
            }

            $values = ['users_id' => $user->id, 'faculty_flag' => $r['faculty_flag'], 'updated_at' => now()];

            // Only when the preview said the fetch may (no department, not admin-set).
            if ($r['write_faculty'] && $facultyId !== null) {
                $values['faculty_id']     = $facultyId;
                $values['faculty_set_by'] = 'clic';
            }

            DB::table('lecturers')->where('lecturer_id', $lecturer->lecturer_id)->update($values);
            $updated++;
        }

        // Record who teaches in the session — the selection screen's search
        // looks only at these lecturers. Never removed (absence ≠ delete).
        $ids = DB::table('lecturers')->whereNotNull('staff_number')
            ->pluck('lecturer_id', 'staff_number')
            ->mapWithKeys(fn ($id, $staff) => [StaffNumber::normalize($staff) => (int) $id])
            ->all();

        $membership = [];

        foreach ($rows as $r) {
            $lecturerId = $ids[StaffNumber::normalize($r['staff'])] ?? null;

            if ($lecturerId !== null && ! empty($r['session_code'])) {
                $membership[] = ['session_code' => $r['session_code'], 'lecturer_id' => $lecturerId, 'created_at' => now()];
            }
        }

        foreach (array_chunk($membership, self::CHUNK) as $chunk) {
            DB::table('session_lecturers')->insertOrIgnore($chunk);
        }

        return [$added, $updated];
    }

    /**
     * @param list<array{staff: string, course_code: string, session_code: string, type: string}> $rows
     */
    private function pool(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        // After lecturers(), so lecturers added in this apply have ids.
        $lecturers = DB::table('lecturers')->whereNotNull('staff_number')
            ->pluck('lecturer_id', 'staff_number')
            ->mapWithKeys(fn ($id, $staff) => [StaffNumber::normalize($staff) => (int) $id])
            ->all();
        $courses  = $this->ids('courses', 'course_code', 'course_id');
        $sessions = $this->sessionIds();

        $values = [];

        foreach ($rows as $r) {
            $lecturerId = $lecturers[StaffNumber::normalize($r['staff'])] ?? null;
            $courseId   = $courses[strtoupper(trim($r['course_code']))] ?? null;
            $sessionId  = $sessions["{$r['session_code']}|{$r['type']}"] ?? null;

            if ($lecturerId === null || $courseId === null || $sessionId === null) {
                throw new RuntimeException("Pool {$r['staff']} / {$r['course_code']}: lecturer, course or session {$r['session_code']} / {$r['type']} is not in SP3.");
            }

            // department_id stays NULL: it is the snapshot taken when the session closes.
            $values[] = [
                'lecturer_id'          => $lecturerId,
                'course_id'            => $courseId,
                'academic_sessions_id' => $sessionId,
                'assigned_at'          => now(),
                'source'               => $this->source,
            ];
        }

        $written = 0;

        foreach (array_chunk($values, self::CHUNK) as $chunk) {
            $written += DB::table('teaching_assignments')->insertOrIgnore($chunk);
        }

        return $written;
    }

    // ------------------------------------------------------------------

    /** @return array<string, int> "SESSIONCODE|TYPE" => academic_sessions_id */
    private function sessionIds(): array
    {
        return DB::table('academic_sessions as a')
            ->join('programme_types as t', 't.id', '=', 'a.programme_type_id')
            ->get(['a.academic_sessions_id', 'a.session_code', 't.code'])
            ->mapWithKeys(fn ($s) => ["{$s->session_code}|{$s->code}" => (int) $s->academic_sessions_id])
            ->all();
    }

    /** @return array<string, object{student_id: int, users_id: ?int}> normalised matric => student */
    private function studentsByMatric(): array
    {
        return DB::table('student')
            ->whereNotNull('matric_number')
            ->get(['student_id', 'users_id', 'matric_number'])
            ->keyBy(fn ($s) => MatricNumber::normalize($s->matric_number))
            ->all();
    }

    /** @return array<string, int> normalised code => id */
    private function ids(string $table, string $codeColumn, string $idColumn): array
    {
        return DB::table($table)
            ->whereNotNull($codeColumn)
            ->pluck($idColumn, $codeColumn)
            ->mapWithKeys(fn ($id, $code) => [strtoupper(trim((string) $code)) => (int) $id])
            ->all();
    }
}
