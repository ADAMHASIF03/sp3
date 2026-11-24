<?php

/**
 * Fixes from the September 2026 security review. Each block names the finding
 * it guards; every test here failed against the code before the fix.
 */

use App\Livewire\Lecturer\FacultyReportList;
use App\Livewire\Student\AddEvaluation;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Evaluate;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Programme;
use App\Models\ProgrammeType;
use App\Models\Question;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use App\Models\User;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/* =====================================================================
 | #3 — a password change or reset ends every other session
 * ===================================================================== */

it('logs out an open session after admin resets the password', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)->get(route('settings.profile'))->assertOk();

    // What StudentList::resetPassword() / LecturerList::resetPassword() do.
    $student->forceFill(['password' => null])->save();

    $this->get(route('settings.profile'))->assertRedirect(route('home'));
    $this->assertGuest();
});

it('logs out other sessions when the password is changed elsewhere', function () {
    $student = User::factory()->student()->create();

    // This session has seen the old password hash.
    $this->actingAs($student)->get(route('settings.profile'))->assertOk();

    // The password changes on another device.
    $student->forceFill(['password' => 'SomethingNew1'])->save();

    $this->get(route('settings.profile'))->assertRedirect();
    $this->assertGuest();
});

it('leaves a session alone when the password has not changed', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)->get(route('settings.profile'))->assertOk();
    $this->get(route('settings.profile'))->assertOk();

    $this->assertAuthenticatedAs($student);
});

/* =====================================================================
 | #8 — submitEvaluation re-checks the pairing, not just mount()
 * ===================================================================== */

function hardenedEvaluationSetup(): array
{
    $faculty = Faculty::create(['faculty_code' => 'F' . uniqid(), 'faculty_name' => 'Fakulti']);
    $type    = ProgrammeType::create(['code' => 'DD-FT', 'name' => 'Diploma & Ijazah Sarjana Muda (Sepenuh Masa)', 'upstream_code' => 1]);
    $prog    = Programme::create(['programme_code' => 'BE02', 'programme_name' => 'Prog', 'faculty_id' => $faculty->faculty_id, 'programme_type_id' => $type->id, 'level' => 'IJAZAH']);

    $session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => '261',
        'status' => 'Y', 'evaluation_open' => 'Y', 'programme_type_id' => $type->id,
    ]);

    $course = Course::create(['course_code' => 'ACC101', 'course_name' => 'Perakaunan', 'credit_hours' => 3]);

    $lecturerUser = User::factory()->lecturer()->create();
    $lecturer     = Lecturer::create(['staff_number' => uniqid('S'), 'users_id' => $lecturerUser->id, 'faculty_id' => $faculty->faculty_id]);

    $studentUser = User::factory()->student()->create();
    $student     = Student::create(['users_id' => $studentUser->id, 'matric_number' => 'M' . uniqid(), 'programme_id' => $prog->programme_id]);

    Subject_Enrollment::create(['student_id' => $student->student_id, 'course_id' => $course->course_id, 'academic_sessions_id' => $session->academic_sessions_id]);

    $pairing = StudentLecturerAssignment::create([
        'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id,
        'course_id' => $course->course_id, 'academic_sessions_id' => $session->academic_sessions_id,
    ]);

    Question::create(['question_id' => 1, 'question_text' => "1. Soalan\n1. Question", 'order_no' => 1]);

    return compact('session', 'course', 'lecturer', 'studentUser', 'student', 'pairing');
}

it('refuses to save an evaluation once the pairing is gone', function () {
    $s = hardenedEvaluationSetup();

    $component = Livewire::actingAs($s['studentUser'])->test(AddEvaluation::class, [
        'course_id'            => $s['course']->course_id,
        'academic_sessions_id' => $s['session']->academic_sessions_id,
        'lecturer_id'          => $s['lecturer']->lecturer_id,
    ]);

    // Removed after the form was opened (re-import, admin correction, or a
    // snapshot replayed by someone else).
    $s['pairing']->delete();

    $component->set('scores.1', 5)->call('submitEvaluation');

    expect(Evaluate::count())->toBe(0);
});

it('still saves a valid evaluation', function () {
    $s = hardenedEvaluationSetup();

    Livewire::actingAs($s['studentUser'])->test(AddEvaluation::class, [
        'course_id'            => $s['course']->course_id,
        'academic_sessions_id' => $s['session']->academic_sessions_id,
        'lecturer_id'          => $s['lecturer']->lecturer_id,
    ])->set('scores.1', 5)->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(Evaluate::where('student_id', $s['student']->student_id)->count())->toBe(1);
});

it('tells the student on the next page that the evaluation was saved', function () {
    // Flux::toast() is lost on a full redirect, so the message travels in the
    // session (App\Support\Toast::next) and the layout shows it.
    $s = hardenedEvaluationSetup();

    Livewire::actingAs($s['studentUser'])->test(AddEvaluation::class, [
        'course_id'            => $s['course']->course_id,
        'academic_sessions_id' => $s['session']->academic_sessions_id,
        'lecturer_id'          => $s['lecturer']->lecturer_id,
    ])->set('scores.1', 5)->call('submitEvaluation')->assertRedirect(route('student.evaluatelist'));

    expect(session(\App\Support\Toast::SESSION_KEY)['slots']['text'] ?? null)
        ->toContain('Evaluation submitted');
});

/* =====================================================================
 | #9 — no raw exception messages shown to users
 * ===================================================================== */

it('never puts an exception message into a toast', function () {
    $offenders = collect(\Illuminate\Support\Facades\File::allFiles(app_path('Livewire')))
        // Flux toasts since 23 Nov 2026 (Toast::next for the next page).
        ->filter(fn ($f) => preg_match('/(Flux::toast|Toast::next)\([^;]*getMessage\(\)/s', $f->getContents()))
        ->map(fn ($f) => $f->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

/* =====================================================================
 | #13 — scope and page-size properties cannot be changed from the browser
 * ===================================================================== */

it('locks the faculty scope on the faculty report list', function () {
    $faculty = Faculty::create(['faculty_code' => 'F1', 'faculty_name' => 'Fakulti']);
    $user    = User::factory()->lecturer()->create();
    Lecturer::create(['staff_number' => uniqid('S'), 'users_id' => $user->id, 'faculty_id' => $faculty->faculty_id, 'can_view_faculty_reports' => true]);

    Livewire::actingAs($user->fresh())->test(FacultyReportList::class)->set('facultyId', 999);
})->throws(CannotUpdateLockedPropertyException::class);

// 'locks the page size on the admin report list' moved to ReportPagesTest
// ('caps the page size to the sizes the table offers'): since 23 Nov 2026 the
// admin report list is a PowerGrid table, which only accepts 10 / 25 / 50.

/* =====================================================================
 | Cache never unserializes objects (Laravel 13 hardening)
 * ===================================================================== */

it('never turns cached text back into a PHP object', function () {
    config(['cache.default' => 'file']);
    \Illuminate\Support\Facades\Cache::forgetDriver('file');

    \Illuminate\Support\Facades\Cache::put('sp3:object-test', new \ArrayObject(['a' => 1]), 60);

    expect(config('cache.serializable_classes'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Cache::get('sp3:object-test'))->not->toBeInstanceOf(\ArrayObject::class);
});

it('keeps the Laravel 12 cache prefix and session cookie names, so a deploy signs nobody out', function () {
    $slug = \Illuminate\Support\Str::slug((string) config('app.name'), '_');

    expect(config('cache.prefix'))->toBe("{$slug}_cache_")
        ->and(config('session.cookie'))->toBe("{$slug}_session")
        ->and(config('database.redis.options.prefix'))->toBe("{$slug}_database_")
        ->and(config('session.serialization', 'php'))->toBe('php');
});
