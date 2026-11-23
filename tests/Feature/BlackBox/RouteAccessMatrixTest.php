<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Models\User;

/*
|--------------------------------------------------------------------------
| BLACK BOX — who may open which page
|--------------------------------------------------------------------------
|
| Specification under test (from the role model in the project brief):
|
|   • A visitor who is not signed in is sent to the login page for every
|     protected page.
|   • A signed-in user may open the pages of their OWN role and is bounced to
|     the front page ('home') from the pages of any OTHER role.
|   • Every signed-in user may open the Settings pages.
|
| The test knows nothing about middleware or controllers: it only signs in as
| each kind of person and asks for each URL. Equivalence classes: guest,
| Admin, Lecturer, Student (4) × page groups (admin, lecturer, student,
| shared) — one representative page per row of the datasets, all of them here
| because the pages are cheap.
*/

beforeEach(function () {
    $this->withoutVite();   // the test is about access, not about the built CSS/JS

    $this->world = qaWorld();

    // Users who can really use their own area.
    $this->people = [
        'Admin' => qaUser('Admin'),
        'Lecturer' => qaLecturer($this->world)->user,
        'Student' => qaStudent($this->world)->user,
    ];
});

dataset('admin pages', [
    'admin.dashboard', 'admin.faculty.list', 'admin.programme.list', 'admin.courses.list',
    'admin.department.list', 'admin.academic-session.list', 'admin.lecturer.list',
    'admin.student.list', 'admin.report.list', 'admin.import.csv',
]);

dataset('lecturer pages', [
    'lecturer.dashboard', 'lecturer.teaching-assignment',
    'lecturer.help.contact', 'lecturer.help.faqs', 'lecturer.help.video',
]);

dataset('student pages', [
    'student.dashboard', 'student.evaluatelist',
    'student.help.contact', 'student.help.faqs', 'student.help.video',
]);

dataset('shared pages', ['settings.profile', 'settings.password', 'settings.appearance']);

// One list of every protected page. (Chaining ->with() multiplies datasets, it does not
// join them — this is the join.)
dataset('all pages', fn () => array_merge(
    ['admin.dashboard', 'admin.faculty.list', 'admin.programme.list', 'admin.courses.list',
        'admin.department.list', 'admin.academic-session.list', 'admin.lecturer.list',
        'admin.student.list', 'admin.report.list', 'admin.import.csv'],
    ['lecturer.dashboard', 'lecturer.teaching-assignment',
        'lecturer.help.contact', 'lecturer.help.faqs', 'lecturer.help.video'],
    ['student.dashboard', 'student.evaluatelist',
        'student.help.contact', 'student.help.faqs', 'student.help.video'],
    ['settings.profile', 'settings.password', 'settings.appearance'],
));

dataset('role pages', fn () => array_merge(
    ['admin.dashboard', 'admin.faculty.list', 'admin.programme.list', 'admin.courses.list',
        'admin.department.list', 'admin.academic-session.list', 'admin.lecturer.list',
        'admin.student.list', 'admin.report.list', 'admin.import.csv'],
    ['lecturer.dashboard', 'lecturer.teaching-assignment',
        'lecturer.help.contact', 'lecturer.help.faqs', 'lecturer.help.video'],
    ['student.dashboard', 'student.evaluatelist',
        'student.help.contact', 'student.help.faqs', 'student.help.video'],
));

/* ---------- guests ---------- */

it('sends a guest to the login page from every protected page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('all pages');

/* ---------- own area: allowed ---------- */

it('lets an admin open every admin page', function (string $route) {
    $this->actingAs($this->people['Admin'])->get(route($route))->assertOk();
})->with('admin pages');

it('lets a lecturer open every lecturer page', function (string $route) {
    $this->actingAs($this->people['Lecturer'])->get(route($route))->assertOk();
})->with('lecturer pages');

it('lets a student open every student page', function (string $route) {
    $this->actingAs($this->people['Student'])->get(route($route))->assertOk();
})->with('student pages');

it('lets every role open the settings pages', function (string $role, string $route) {
    $this->actingAs($this->people[$role])->get(route($route))->assertOk();
})->with(['Admin', 'Lecturer', 'Student'])->with('shared pages');

/* ---------- other roles' areas: bounced to the front page ---------- */

it('bounces a lecturer and a student away from every admin page', function (string $role, string $route) {
    $this->actingAs($this->people[$role])->get(route($route))->assertRedirect(route('home'));
})->with(['Lecturer', 'Student'])->with('admin pages');

it('bounces an admin and a student away from every lecturer page', function (string $role, string $route) {
    $this->actingAs($this->people[$role])->get(route($route))->assertRedirect(route('home'));
})->with(['Admin', 'Student'])->with('lecturer pages');

it('bounces an admin and a lecturer away from every student page', function (string $role, string $route) {
    $this->actingAs($this->people[$role])->get(route($route))->assertRedirect(route('home'));
})->with(['Admin', 'Lecturer'])->with('student pages');

/* ---------- boundary: an account with no role at all ---------- */

it('gives an account with no role no access to any role area', function (string $route) {
    $nobody = User::create(['name' => 'No Role', 'email' => 'norole@uis.edu.my', 'password' => null]);

    $this->actingAs($nobody)->get(route($route))->assertRedirect(route('home'));
})->with('role pages');

/* ---------- the front page ---------- */

it('shows the login page to a guest', function () {
    $this->get(route('home'))->assertOk()->assertSee('Sign in');
});

it('does not show the login page to someone already signed in', function (string $role) {
    $this->actingAs($this->people[$role])->get(route('home'))->assertRedirect();
})->with(['Admin', 'Lecturer', 'Student']);

it('has no admin help desk pages (one admin, no manual needed)', function (string $route) {
    // Removed 23 Nov 2026. The lecturer and student help desks stay.
    expect(\Illuminate\Support\Facades\Route::has($route))->toBeFalse();
})->with(['admin.help.manual', 'admin.help.video', 'admin.help.video.stream']);
