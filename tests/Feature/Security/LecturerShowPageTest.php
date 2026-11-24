<?php

use App\Livewire\Admin\Lecturer\LecturerShow;
use App\Models\Lecturer;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Lecturers → one lecturer (admin.lecturer.show), Flux since 23 Nov 2026.
 |
 |  - Admin only (the component checks, not just the route).
 |  - The student list comes from student_lecturer_assignments for THIS
 |    lecturer only (CLAUDE.md: the authoritative pairing).
 |  - Course and status filters are client-writable: only values the page
 |    offers are used, anything else is ignored.
 |  - The profile shows what the list's badges show (HOD, faculty reports,
 |    no email, never signed in), so an admin can act on it.
 */

function lsCourse(array $world, string $code, Lecturer $lecturer): int
{
    $courseId = DB::table('courses')->insertGetId(['course_code' => $code, 'course_name' => "COURSE {$code}", 'credit_hours' => 3]);

    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $courseId,
        'academic_sessions_id' => $world['session_id'], 'assigned_at' => now(),
    ]);

    return $courseId;
}

function lsPair(array $world, $student, Lecturer $lecturer, int $courseId): void
{
    DB::table('student_lecturer_assignments')->insert([
        'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
        'course_id' => $courseId, 'academic_sessions_id' => $world['session_id'],
    ]);
}

function lsEvaluate(array $world, $student, Lecturer $lecturer, int $courseId): void
{
    DB::table('evaluation')->insert([
        'student_id' => $student->student_id, 'question_id' => 1, 'course_id' => $courseId,
        'lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);
}

beforeEach(function () {
    $this->world    = qaWorld();
    $this->admin    = qaUser('Admin');
    $this->lecturer = qaLecturer($this->world)->load('user');

    $this->done    = qaStudent($this->world, '23BE001');
    $this->pending = qaStudent($this->world, '23BE002');

    qaEnrol($this->done, $this->lecturer, $this->world);
    qaEnrol($this->pending, $this->lecturer, $this->world);
    lsEvaluate($this->world, $this->done, $this->lecturer, $this->world['course_id']);
});

function showPage(Lecturer $lecturer)
{
    return Livewire::test(LecturerShow::class, ['lecturer' => $lecturer]);
}

/* ------------------------------------------------------------ access */

it('forbids non-admins from opening a lecturer page', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(LecturerShow::class, ['lecturer' => $this->lecturer])
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

/* ------------------------------------------------------------ profile */

it('shows the profile with faculty, department and report access', function () {
    DB::table('departments')->where('department_id', $this->world['department_id'])
        ->update(['head_lecturer_id' => $this->lecturer->lecturer_id]);
    $this->lecturer->forceFill(['can_view_faculty_reports' => true])->save();

    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->assertSee($this->lecturer->user->name)
        ->assertSee('1454')
        ->assertSee('FACULTY OF EDUCATION')
        ->assertSee('JABATAN PENDIDIKAN ASAS')
        ->assertSee('HOD of JABATAN PENDIDIKAN ASAS')
        ->assertSee('Faculty reports');
});

it('shows the programme type of each active session', function () {
    // Two sessions can share a semester and year; the type tells them apart.
    $asasi = DB::table('programme_types')->insertGetId(['name' => 'ASASI', 'code' => 'AS-FT', 'upstream_code' => 2]);
    DB::table('academic_sessions')->insert([
        'session_code' => '1272', 'academic_year' => '2026/2027', 'term' => 1,
        'programme_type_id' => $asasi, 'status' => 'Y', 'evaluation_open' => 'N',
    ]);

    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->assertSee('DIPLOMA')
        ->assertSee('ASASI');
});

it('warns when the lecturer has no email or never signed in', function () {
    $user = qaUser('Lecturer', email: '', password: '');
    $l = Lecturer::create(['staff_number' => '7777', 'users_id' => $user->id, 'faculty_id' => $this->world['faculty_id']]);

    $this->actingAs($this->admin);

    showPage($l)
        ->assertSee('No email')
        ->assertSee('Never signed in')
        ->assertSee('No department');
});

/* ------------------------------------------------------------ students */

it('lists only the students paired with this lecturer', function () {
    $other   = qaLecturer($this->world, '9999');
    $someone = qaStudent($this->world, '23BE999');
    lsPair($this->world, $someone, $other, $this->world['course_id']);

    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->assertSee('23BE001')
        ->assertSee('23BE002')
        ->assertDontSee('23BE999');
});

it('filters students by evaluation status', function () {
    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->set('statusFilter', 'pending')
        ->assertSee('23BE002')
        ->assertDontSee('23BE001')
        ->set('statusFilter', 'done')
        ->assertSee('23BE001')
        ->assertDontSee('23BE002');
});

it('filters students by course', function () {
    $second  = lsCourse($this->world, 'PBIM4000', $this->lecturer);
    $another = qaStudent($this->world, '23BE003');
    lsPair($this->world, $another, $this->lecturer, $second);

    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->set('courseFilter', (string) $second)
        ->assertSee('23BE003')
        ->assertDontSee('23BE001')
        ->assertDontSee('23BE002');
});

it('ignores filter values the page does not offer', function (string $filter, string $value) {
    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->set($filter, $value)
        ->assertOk()
        ->assertSee('23BE001')
        ->assertSee('23BE002');
})->with([
    'course, not an integer' => ['courseFilter', '1 OR 1=1'],
    'status, unknown'        => ['statusFilter', "pending' OR '1'='1"],
]);

it('ignores a course this lecturer does not teach', function () {
    $other  = qaLecturer($this->world, '9998');
    $theirs = lsCourse($this->world, 'XXXX1000', $other);

    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->set('courseFilter', (string) $theirs)
        ->assertSee('23BE001')
        ->assertSee('23BE002');
});

it('jumps to the students who have not evaluated yet', function () {
    $this->actingAs($this->admin);

    showPage($this->lecturer)
        ->call('showPending')
        ->assertSet('statusFilter', 'pending')
        ->assertSee('23BE002')
        ->assertDontSee('23BE001');
});
