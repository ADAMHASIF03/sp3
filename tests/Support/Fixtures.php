<?php

/*
|--------------------------------------------------------------------------
| Shared fixtures for the white-box and black-box suites
|--------------------------------------------------------------------------
|
| Plain functions (prefixed `qa`) so every test file can build the same small
| "university" in a few lines. Rows go in with DB::table() on purpose: the
| point of these suites is to exercise the application, not to depend on the
| mass-assignment rules of the models being tested.
|
| Load with:  require_once __DIR__ . '/../../Support/Fixtures.php';
*/

use App\Models\Lecturer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A user with a role. `role` is guarded, so it is forced on after create.
 * Signed-in accounts need a password: LogoutResetAccounts ends the session of any
 * account whose password is NULL (an admin "reset"). Pass `$password = ''` to
 * get that NULL-password account on purpose.
 */
function qaUser(string $role, ?string $email = null, ?string $password = 'Password123'): User
{
    $user = User::create([
        'name' => "{$role} ".uniqid(),
        'email' => $email ?? strtolower($role).uniqid().'@uis.edu.my',
        'password' => $password === '' ? null : $password,
    ]);
    $user->forceFill(['role' => $role])->save();

    return $user->fresh();
}

/**
 * The reference data every scenario needs: one faculty, department, programme
 * type, programme, course, an ACTIVE session with evaluation OPEN, and the 12
 * standard questions (orders 1–12 → the three scoring sections).
 *
 * @param  array<string, mixed>  $session  overrides for the academic_sessions row
 */
function qaWorld(array $session = []): array
{
    $typeId = DB::table('programme_types')->insertGetId(['name' => 'DIPLOMA', 'code' => 'DD-FT', 'upstream_code' => 1]);

    $facultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S7', 'faculty_name' => 'FACULTY OF EDUCATION']);

    $departmentId = DB::table('departments')->insertGetId([
        'faculty_id' => $facultyId, 'code' => 'JPA', 'name' => 'JABATAN PENDIDIKAN ASAS',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $programmeId = DB::table('programmes')->insertGetId([
        'programme_code' => 'BE02', 'programme_name' => 'PENDIDIKAN ISLAM', 'level' => 'Degree',
        'faculty_id' => $facultyId, 'programme_type_id' => $typeId,
    ]);

    $courseId = DB::table('courses')->insertGetId(['course_code' => 'PBIM3073', 'course_name' => 'PEDAGOGI', 'credit_hours' => 3]);

    $sessionId = DB::table('academic_sessions')->insertGetId($session + [
        'session_code' => '1271', 'academic_year' => '2026/2027', 'term' => 1,
        'programme_type_id' => $typeId, 'status' => 'Y', 'evaluation_open' => 'Y',
    ]);

    foreach (range(1, 12) as $n) {
        DB::table('question')->insert(['question_id' => $n, 'question_text' => "Question {$n}", 'order_no' => $n]);
    }

    return [
        'type_id' => $typeId, 'faculty_id' => $facultyId, 'department_id' => $departmentId,
        'programme_id' => $programmeId, 'course_id' => $courseId, 'session_id' => $sessionId,
    ];
}

/** A student account + student row, on the world's programme. */
function qaStudent(array $world, string $matric = '23BE001'): Student
{
    $user = qaUser('Student');

    return Student::create([
        'matric_number' => $matric, 'users_id' => $user->id, 'programme_id' => $world['programme_id'],
    ]);
}

/**
 * A lecturer account + lecturer row. By default in a faculty AND a department,
 * so the "choose your department first" middleware lets them through.
 */
function qaLecturer(array $world, string $staff = '1454', bool $tagged = true): Lecturer
{
    $user = qaUser('Lecturer');

    return Lecturer::create([
        'staff_number' => $staff,
        'users_id' => $user->id,
        'faculty_id' => $tagged ? $world['faculty_id'] : null,
        'department_id' => $tagged ? $world['department_id'] : null,
    ]);
}

/** Enrol the student in the world's course, teach it, and pair the two. */
function qaEnrol(Student $student, Lecturer $lecturer, array $world): void
{
    DB::table('subject_enrollment')->insertOrIgnore([
        'student_id' => $student->student_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'],
    ]);

    DB::table('teaching_assignments')->insertOrIgnore([
        'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'], 'assigned_at' => now(),
    ]);

    DB::table('student_lecturer_assignments')->insertOrIgnore([
        'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
        'course_id' => $world['course_id'], 'academic_sessions_id' => $world['session_id'],
    ]);
}
