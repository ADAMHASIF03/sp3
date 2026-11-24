<?php

use App\Livewire\Admin\Student\StudentShow;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Students → one student (admin.student.show), Flux since 23 Nov 2026,
 | the same layout as the lecturer page.
 |
 |  - Admin only, checked on every request.
 |  - For each course the student is enrolled in this session: the lecturer(s)
 |    they are paired with (student_lecturer_assignments, the authoritative
 |    pairing) and whether they have evaluated them yet.
 */

beforeEach(function () {
    $this->world    = qaWorld();
    $this->admin    = qaUser('Admin');
    $this->student  = qaStudent($this->world, '23BE001')->load('user');
    $this->lecturer = qaLecturer($this->world)->load('user');

    qaEnrol($this->student, $this->lecturer, $this->world);
});

function studentPage(Student $student)
{
    return Livewire::test(StudentShow::class, ['student' => $student]);
}

it('forbids non-admins from opening a student page', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(StudentShow::class, ['student' => $this->student])
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('shows the profile with programme, type, faculty and session', function () {
    $this->actingAs($this->admin);

    studentPage($this->student)
        ->assertSee($this->student->user->name)
        ->assertSee('23BE001')
        ->assertSee('PENDIDIKAN ISLAM')
        ->assertSee('DIPLOMA')
        ->assertSee('FACULTY OF EDUCATION')
        ->assertSee('Semester 1 · 2026/2027');
});

it('warns when the student has no email or never signed in', function () {
    $user = qaUser('Student', email: '', password: '');
    $s = Student::create(['matric_number' => '23BE999', 'users_id' => $user->id, 'programme_id' => $this->world['programme_id']]);

    $this->actingAs($this->admin);

    studentPage($s)
        ->assertSee('No email')
        ->assertSee('Never signed in');
});

it('lists the lecturers to evaluate with their status', function () {
    $this->actingAs($this->admin);

    studentPage($this->student)
        ->assertSee('PBIM3073')
        ->assertSee($this->lecturer->user->name)
        ->assertSeeHtml(route('admin.lecturer.show', $this->lecturer->lecturer_id))
        ->assertSee('Not yet');

    DB::table('evaluation')->insert([
        'student_id' => $this->student->student_id, 'question_id' => 1, 'course_id' => $this->world['course_id'],
        'lecturer_id' => $this->lecturer->lecturer_id, 'academic_sessions_id' => $this->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);

    studentPage($this->student)
        ->assertSee('Evaluated')
        ->assertDontSee('Not yet');
});

it('shows a course with no lecturer chosen yet', function () {
    $courseId = DB::table('courses')->insertGetId(['course_code' => 'PBIM4000', 'course_name' => 'KAEDAH', 'credit_hours' => 3]);
    DB::table('subject_enrollment')->insert([
        'student_id' => $this->student->student_id, 'course_id' => $courseId,
        'academic_sessions_id' => $this->world['session_id'],
    ]);

    $this->actingAs($this->admin);

    studentPage($this->student)
        ->assertSee('PBIM4000')
        ->assertSee('No lecturer chosen');
});

it('does not list another student\'s lecturers', function () {
    $other     = qaStudent($this->world, '23BE002');
    $otherLect = qaLecturer($this->world, '9999')->load('user');
    qaEnrol($other, $otherLect, $this->world);

    $this->actingAs($this->admin);

    studentPage($this->student)
        ->assertSee($this->lecturer->user->name)
        ->assertDontSee($otherLect->user->name);
});
