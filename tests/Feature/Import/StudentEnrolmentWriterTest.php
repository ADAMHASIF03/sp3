<?php

use App\Models\Student;
use App\Models\User;
use App\Support\Clic\StudentEnrolmentWriter;
use Illuminate\Support\Facades\DB;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| "Apply students & enrolment" writes into SP3 only — no CLiC needed, runs in CI.
| qaWorld(): programme BE02 (DD-FT), course PBIM3073, session 1271 / DD-FT.
*/

beforeEach(function () {
    $this->world = qaWorld();
});

function enrolmentPlan(array $overrides = []): array
{
    return array_merge([
        'student' => [
            ['matric' => '2552001', 'name' => 'ALI BIN ABU', 'email' => 'Ali@Siswa.UIS.edu.my', 'programme_code' => 'BE02'],
        ],
        'deactivate'   => [],
        'reactivate'   => [],
        'enrol_add'    => [
            ['matric' => '2552001', 'course_code' => 'PBIM3073', 'session_code' => '1271', 'type' => 'DD-FT'],
        ],
        'enrol_remove' => [],
    ], $overrides);
}

it('creates a student account with role Student and no password, then enrols it', function () {
    $result = (new StudentEnrolmentWriter())->apply(enrolmentPlan());

    $student = Student::where('matric_number', '2552001')->firstOrFail();
    $user    = User::findOrFail($student->users_id);

    expect($result['students_added'])->toBe(1)
        ->and($result['enrolments_added'])->toBe(1)
        ->and($user->role)->toBe('Student')
        ->and($user->password)->toBeNull()
        ->and($user->email)->toBe('ali@siswa.uis.edu.my')
        ->and($student->programme_id)->toBe($this->world['programme_id'])
        ->and(DB::table('subject_enrollment')->where([
            'student_id' => $student->student_id, 'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'],
        ])->exists())->toBeTrue();
});

it('updates name and programme but keeps the SP3 email when CLiC has none', function () {
    $student = qaStudent($this->world, '2552001');
    $before  = $student->user->email;

    (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student'   => [['matric' => '2552001', 'name' => 'NEW NAME', 'email' => null, 'programme_code' => 'BE02']],
        'enrol_add' => [],
    ]));

    $user = $student->user->fresh();

    expect($user->name)->toBe('NEW NAME')
        ->and($user->email)->toBe($before)
        ->and(Student::where('matric_number', '2552001')->count())->toBe(1);
});

it('deactivates a student who left and switches them back on when they return', function () {
    $student = qaStudent($this->world, '2552001');

    (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'deactivate' => [['matric' => '2552001', 'reason' => 'CLiC: QUIT']],
    ]));

    $user = $student->user->fresh();
    expect($user->isDeactivated())->toBeTrue()
        ->and($user->deactivated_reason)->toBe('CLiC: QUIT');

    (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'reactivate' => [['matric' => '2552001']],
    ]));

    $user = $user->fresh();
    expect($user->isDeactivated())->toBeFalse()
        ->and($user->deactivated_reason)->toBeNull();
});

it('removes a dropped course with its unused lecturer choices, and logs each choice', function () {
    $student  = qaStudent($this->world, '2552001');
    $lecturer = qaLecturer($this->world, '1454');
    qaEnrol($student, $lecturer, $this->world);

    $result = (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'enrol_remove' => [[
            'student_id' => $student->student_id, 'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'], 'reason' => 'dropped in CLiC',
        ]],
    ]));

    $log = DB::table('student_lecturer_assignment_logs')->first();

    expect($result['enrolments_removed'])->toBe(1)
        ->and($result['choices_removed'])->toBe(1)
        ->and(DB::table('subject_enrollment')->count())->toBe(0)
        ->and(DB::table('student_lecturer_assignments')->count())->toBe(0)
        ->and($log->action)->toBe('remove')
        ->and($log->lecturer_id)->toBe($lecturer->lecturer_id)
        ->and($log->users_id)->toBeNull()
        ->and($log->reason)->toBe('CLiC fetch: dropped in CLiC');
});

it('never deletes an evaluated enrolment or its evaluation, even if the preview said remove', function () {
    $student  = qaStudent($this->world, '2552001');
    $lecturer = qaLecturer($this->world, '1454');
    qaEnrol($student, $lecturer, $this->world);

    // Evaluated after the preview was taken.
    DB::table('evaluation')->insert([
        'student_id' => $student->student_id, 'question_id' => 1, 'course_id' => $this->world['course_id'],
        'lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $this->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);

    $result = (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'enrol_remove' => [[
            'student_id' => $student->student_id, 'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'], 'reason' => 'dropped in CLiC',
        ]],
    ]));

    expect($result['enrolments_kept'])->toBe(1)
        ->and($result['enrolments_removed'])->toBe(0)
        ->and(DB::table('subject_enrollment')->count())->toBe(1)
        ->and(DB::table('student_lecturer_assignments')->count())->toBe(1)
        ->and(DB::table('evaluation')->count())->toBe(1)
        ->and(DB::table('student_lecturer_assignment_logs')->count())->toBe(0);
});

it('writes nothing at all when an enrolment cannot be placed', function () {
    // Session 9999 does not exist — the enrol step throws, and the student
    // created before it must be rolled back.
    expect(fn () => (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'enrol_add' => [['matric' => '2552001', 'course_code' => 'PBIM3073', 'session_code' => '9999', 'type' => 'DD-FT']],
    ])))->toThrow(RuntimeException::class);

    expect(Student::where('matric_number', '2552001')->exists())->toBeFalse()
        ->and(User::where('email', 'ali@siswa.uis.edu.my')->exists())->toBeFalse();
});

// ---------------------------------------------------------------------------
// Lecturers and the lecturer pool
// ---------------------------------------------------------------------------

it('creates a lecturer account with role Lecturer, unpadded staff number and CLiC faculty, then pools it', function () {
    $result = (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'lecturer' => [[
            'staff' => '0132', 'name' => 'DR AMINAH', 'email' => 'Aminah@uis.edu.my',
            'faculty_code' => 'S7', 'write_faculty' => true, 'faculty_flag' => null,
        ]],
        'pool_add' => [['staff' => '132', 'course_code' => 'PBIM3073', 'session_code' => '1271', 'type' => 'DD-FT']],
    ]));

    $lecturer = DB::table('lecturers')->where('staff_number', '132')->first();
    $user     = User::findOrFail($lecturer->users_id);
    $pool     = DB::table('teaching_assignments')->where('lecturer_id', $lecturer->lecturer_id)->first();

    expect($result['lecturers_added'])->toBe(1)
        ->and($result['pool_added'])->toBe(1)
        ->and($user->role)->toBe('Lecturer')
        ->and($user->password)->toBeNull()
        ->and($user->email)->toBe('aminah@uis.edu.my')
        ->and($lecturer->faculty_id)->toBe($this->world['faculty_id'])
        ->and($lecturer->faculty_set_by)->toBe('clic')
        ->and($pool->course_id)->toBe($this->world['course_id'])
        ->and($pool->academic_sessions_id)->toBe($this->world['session_id'])
        ->and($pool->source)->toBe('clic')
        ->and($pool->department_id)->toBeNull();
});

it('leaves faculty and department alone for a lecturer who has a department, and stores the flag', function () {
    $other    = DB::table('faculty')->insertGetId(['faculty_code' => 'S1', 'faculty_name' => 'FAKULTI LAIN']);
    $lecturer = qaLecturer($this->world, '1454'); // in S7, department JPA

    (new StudentEnrolmentWriter())->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'lecturer' => [[
            'staff' => '1454', 'name' => 'NEW NAME', 'email' => null,
            'faculty_code' => 'S1', 'write_faculty' => false,
            'faculty_flag' => 'Department is in S7; CLiC says S1',
        ]],
    ]));

    $row = DB::table('lecturers')->where('lecturer_id', $lecturer->lecturer_id)->first();

    expect($row->faculty_id)->toBe($this->world['faculty_id'])
        ->and($row->faculty_id)->not->toBe($other)
        ->and($row->department_id)->toBe($this->world['department_id'])
        ->and($row->faculty_flag)->toBe('Department is in S7; CLiC says S1')
        ->and($lecturer->user->fresh()->name)->toBe('NEW NAME');
});

it('adds each pool row once however many times it is applied', function () {
    $lecturer = qaLecturer($this->world, '1454');
    $plan     = enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'pool_add' => [['staff' => '1454', 'course_code' => 'PBIM3073', 'session_code' => '1271', 'type' => 'DD-FT']],
    ]);

    (new StudentEnrolmentWriter())->apply($plan);
    (new StudentEnrolmentWriter())->apply($plan);

    expect(DB::table('teaching_assignments')->where('lecturer_id', $lecturer->lecturer_id)->count())->toBe(1);
});

it('labels pool rows and removal logs with the source it was built for', function () {
    $lecturer = qaLecturer($this->world, '1454');
    $student  = qaStudent($this->world, '2552001');
    qaEnrol($student, $lecturer, $this->world);

    (new StudentEnrolmentWriter('ecampus'))->apply(enrolmentPlan([
        'student' => [], 'enrol_add' => [],
        'enrol_remove' => [[
            'student_id' => $student->student_id, 'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'], 'reason' => 'dropped in e-Campus',
        ]],
        'pool_add' => [['staff' => '1454', 'course_code' => 'PBIM3073', 'session_code' => '1271', 'type' => 'DD-FT']],
    ]));

    expect(DB::table('student_lecturer_assignment_logs')->value('reason'))->toBe('e-Campus CSV: dropped in e-Campus')
        // qaEnrol already made the pool row (no source); a second source never duplicates it.
        ->and(DB::table('teaching_assignments')->where('lecturer_id', $lecturer->lecturer_id)->count())->toBe(1);
});

it('refuses a source it does not know', function () {
    expect(fn () => new StudentEnrolmentWriter('excel'))->toThrow(InvalidArgumentException::class);
});
