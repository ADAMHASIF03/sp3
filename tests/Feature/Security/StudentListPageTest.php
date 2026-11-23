<?php

use App\Livewire\Admin\Student\StudentList;
use App\Livewire\Admin\Student\StudentTable;
use App\Models\Student;
use App\Models\User;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Students page (StudentList), 23 Nov 2026.
 |
 | The list is StudentTable (PowerGrid). This page owns the one action, reset
 | password: the table's Actions menu dispatches an event, the page confirms
 | in a Flux modal, then resets.
 |
 |  - "Reset all student passwords" is gone (SMTP is configured, so students
 |    recover their own accounts by email; one click wiping every student
 |    password is too dangerous to keep as an endpoint).
 |  - The old per-row helpers (counts, subjects, canDelete) and the unused
 |    delete endpoints are gone too: public, unchecked, N+1 from Blade.
 |  - The student a confirmation is about is #[Locked].
 */

function slStudent(array $world, ?string $email = null): Student
{
    $user = qaUser('Student', $email);

    return Student::create([
        'matric_number' => strtoupper(uniqid('M')), 'users_id' => $user->id, 'programme_id' => $world['programme_id'],
    ])->load('user');
}

beforeEach(function () {
    $this->world = qaWorld();
    $this->admin = qaUser('Admin');
});

/* ------------------------------------------------------------ page */

it('shows the student table to an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->assertOk()
        ->assertSeeLivewire(StudentTable::class);
});

it('does not render the student table for a non-admin', function () {
    Livewire::actingAs(qaUser('Lecturer'))
        ->test(StudentList::class)
        ->assertDontSeeLivewire(StudentTable::class);
});

/* ------------------------------------------------------------ removed endpoints */

it('no longer offers resetting every student password at once', function () {
    $s = slStudent($this->world);

    try {
        Livewire::actingAs($this->admin)
            ->test(StudentList::class)
            ->call('resetAllStudentPasswords');
    } catch (MethodNotFoundException) {
        // expected
    }

    expect($s->user->fresh()->password)->not->toBeNull();
    expect(method_exists(StudentList::class, 'resetAllStudentPasswords'))->toBeFalse();
});

it('no longer exposes the old per-row helpers and delete endpoints', function (string $method) {
    $s = slStudent($this->world);

    Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->call($method, $s->student_id);
})->with([
    'getSubjectEnrollmentCount',
    'getStudentEvaluationCount',
    'getEnrollmentDetails',
    'getEnrollmentCount',
    'getEvaluationCount',
    'getEnrolledSubjects',
    'canDelete',
    'confirmDelete',
])->throws(MethodNotFoundException::class);

/* ------------------------------------------------------------ reset password */

it('resets a password only after the admin confirms', function () {
    $s = slStudent($this->world);

    $page = Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->call('confirmResetPassword', $s->student_id)
        ->assertSet('selectedId', $s->student_id);

    expect($s->user->fresh()->password)->not->toBeNull();

    $page->call('resetSelectedPassword');

    expect($s->user->fresh()->password)->toBeNull();
});

it('does not let the browser switch which student a confirmation is about', function () {
    $a = slStudent($this->world);
    $b = slStudent($this->world);

    Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->call('confirmResetPassword', $a->student_id)
        ->set('selectedId', $b->student_id);
})->throws(CannotUpdateLockedPropertyException::class);

it('forbids a non-admin from resetting a password', function (string $method) {
    $s = slStudent($this->world);

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(StudentList::class)
        ->call($method, $s->student_id)
        ->assertForbidden();

    expect($s->user->fresh()->password)->not->toBeNull();
})->with(['confirmResetPassword', 'resetPassword']);

it('refuses to reset a password when no student was chosen', function () {
    Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->call('resetSelectedPassword')
        ->assertNotFound();
});

it('only resets the chosen student', function () {
    $a = slStudent($this->world);
    $b = slStudent($this->world);
    $lecturer = qaUser('Lecturer');

    Livewire::actingAs($this->admin)
        ->test(StudentList::class)
        ->call('confirmResetPassword', $a->student_id)
        ->call('resetSelectedPassword');

    expect($a->user->fresh()->password)->toBeNull()
        ->and($b->user->fresh()->password)->not->toBeNull()
        ->and(User::find($lecturer->id)->password)->not->toBeNull();
});
