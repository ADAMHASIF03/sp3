<?php

use App\Livewire\Student\ChooseLecturers;
use App\Support\LecturerSelection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| "My lecturer isn't listed" — faculty filter and checkbox picking (20 Nov 2026).
|
| $facultyId is client-writable (CLAUDE.md): it may only narrow the list to a
| faculty that has an active lecturer (1 Dec 2026: no longer only this
| session's teaching lecturers). Anything else is ignored, never trusted and
| never an error page.
|
| qaWorld(): faculty S7 "FACULTY OF EDUCATION", session 1271, course PBIM3073.
*/

beforeEach(function () {
    $this->world   = qaWorld(['student_selection' => true]);
    $this->student = qaStudent($this->world, '2552001');

    DB::table('subject_enrollment')->insert([
        'student_id' => $this->student->student_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'],
    ]);

    // Teaching in this session, in the world's faculty.
    $this->teacher = qaLecturer($this->world, '1002');
    $this->teacher->user->forceFill(['name' => 'DR SEARCHABLE TEACHER'])->save();
    DB::table('session_lecturers')->insert(['session_code' => '1271', 'lecturer_id' => $this->teacher->lecturer_id, 'created_at' => now()]);

    // Teaching in this session, in a second faculty.
    $this->otherFacultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S9', 'faculty_name' => 'FACULTY OF SOCIAL SCIENCE']);
    $this->other = qaLecturer($this->world, '1004');
    $this->other->forceFill(['faculty_id' => $this->otherFacultyId])->save();
    $this->other->user->forceFill(['name' => 'DR SEARCHABLE OTHER'])->save();
    DB::table('session_lecturers')->insert(['session_code' => '1271', 'lecturer_id' => $this->other->lecturer_id, 'created_at' => now()]);

    // A faculty with nobody teaching this session.
    $this->emptyFacultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S0', 'faculty_name' => 'FACULTY WITH NOBODY']);
});

function filterPage()
{
    return Livewire::actingAs(test()->student->user)
        ->test(ChooseLecturers::class, ['course_id' => test()->world['course_id']]);
}

it('offers every faculty with an active lecturer, and none without', function () {
    // A third faculty whose only lecturer is not on this session's teaching list
    // (CLiC has not tagged them yet): still offered, since the search finds them.
    $untaggedFacultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S8', 'faculty_name' => 'FACULTY NOT TAGGED YET']);
    $untagged = qaLecturer($this->world, '1005');
    $untagged->forceFill(['faculty_id' => $untaggedFacultyId])->save();

    $ids = LecturerSelection::faculties()->pluck('faculty_id')->map(fn ($id) => (int) $id)->all();

    expect($ids)->toEqualCanonicalizing([$this->world['faculty_id'], $this->otherFacultyId, $untaggedFacultyId]);
});

it('lists a faculty\'s teaching lecturers without typing a name', function () {
    filterPage()
        ->set('facultyId', (string) $this->otherFacultyId)
        ->assertSeeText('DR SEARCHABLE OTHER')
        ->assertDontSeeText('DR SEARCHABLE TEACHER');
});

it('narrows a name search to the chosen faculty', function () {
    filterPage()
        ->set('search', 'SEARCHABLE')
        ->set('facultyId', (string) $this->world['faculty_id'])
        ->assertSeeText('DR SEARCHABLE TEACHER')
        ->assertDontSeeText('DR SEARCHABLE OTHER');
});

it('ignores a faculty the student could not have picked', function (string $value) {
    // Not offered, not a number, or nobody teaching there: treated as "All faculties".
    filterPage()
        ->set('search', 'SEARCHABLE')
        ->set('facultyId', $value)
        ->assertOk()
        ->assertSeeText('DR SEARCHABLE TEACHER')
        ->assertSeeText('DR SEARCHABLE OTHER');
})->with([
    'unknown id'         => ['999999'],
    'not a number'       => ['1 OR 1=1'],
    'faculty with nobody' => [fn () => (string) $this->emptyFacultyId],
]);

it('finds capital-letter names when the student types in small letters', function () {
    expect(LecturerSelection::search('1271', 'searchable teacher')->pluck('lecturer_id')->all())
        ->toBe([$this->teacher->lecturer_id]);
});

it('keeps a picked lecturer in the results, ticked, so the student can pick several', function () {
    $page = filterPage()->set('search', 'SEARCHABLE');

    $page->call('add', $this->teacher->lecturer_id);

    $page->assertSet('search', 'SEARCHABLE')
        ->assertSeeText('DR SEARCHABLE TEACHER')
        ->assertSeeText('DR SEARCHABLE OTHER');

    expect(DB::table('student_lecturer_assignments')->where('lecturer_id', $this->teacher->lecturer_id)->exists())->toBeTrue();
});
