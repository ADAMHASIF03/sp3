<?php

use App\Livewire\Student\ChooseLecturers;
use App\Livewire\Student\EvaluateList;
use App\Support\LecturerSelection;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
| Student lecturer selection (from 262). Every rule from the spec's table,
| plus the 12 Nov change: pool first, search picks marked and never suggested
| to others. 1 Dec change: the search covers every active lecturer, with this
| session's teaching lecturers listed first.
|
| qaWorld(): course PBIM3073 in session 1271 / DD-FT, open for evaluation.
*/

beforeEach(function () {
    $this->world   = qaWorld(['student_selection' => true]);
    $this->student = qaStudent($this->world, '2552001');

    DB::table('subject_enrollment')->insert([
        'student_id' => $this->student->student_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'],
    ]);

    // In the course's pool (from CLiC).
    $this->pooled = qaLecturer($this->world, '1001');
    $this->pooled->user->forceFill(['name' => 'DR POOLED PERSON'])->save();
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->pooled->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(), 'source' => 'clic',
    ]);

    // Teaching in this session, but not tagged to this course.
    $this->teacher = qaLecturer($this->world, '1002');
    $this->teacher->user->forceFill(['name' => 'DR SEARCHABLE TEACHER'])->save();
    DB::table('session_lecturers')->insert(['session_code' => '1271', 'lecturer_id' => $this->teacher->lecturer_id, 'created_at' => now()]);

    // A lecturer who does not teach in this session at all.
    $this->stranger = qaLecturer($this->world, '1003');
    $this->stranger->user->forceFill(['name' => 'DR STRANGER ELSEWHERE'])->save();
});

function choosePage()
{
    return Livewire::actingAs(test()->student->user)
        ->test(ChooseLecturers::class, ['course_id' => test()->world['course_id']]);
}

function slaRow(int $lecturerId): ?object
{
    return DB::table('student_lecturer_assignments')->where([
        'student_id' => test()->student->student_id, 'lecturer_id' => $lecturerId,
        'course_id' => test()->world['course_id'], 'academic_sessions_id' => test()->world['session_id'],
    ])->first();
}

/* ------------------------------------------------------------ choosing */

it('adds a lecturer from the pool, marked as pool and logged', function () {
    choosePage()->call('add', $this->pooled->lecturer_id);

    $row = slaRow($this->pooled->lecturer_id);
    $log = DB::table('student_lecturer_assignment_logs')->first();

    expect($row)->not->toBeNull()
        ->and($row->source)->toBe('pool')
        ->and($row->chosen_at)->not->toBeNull()
        ->and($log->action)->toBe('add')
        ->and($log->users_id)->toBe($this->student->users_id);
});

it('adds a lecturer found by search, marked as search, and gives results a pool row', function () {
    choosePage()->call('add', $this->teacher->lecturer_id);

    $pool = DB::table('teaching_assignments')->where([
        'lecturer_id' => $this->teacher->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'],
    ])->first();

    expect(slaRow($this->teacher->lecturer_id)->source)->toBe('search')
        ->and($pool->source)->toBe('student');
});

it('lets a student pick a lecturer missing from this session\'s teaching list', function () {
    // 1 Dec 2026: CLiC tagging can lag (staff 673 was teaching but untagged), so
    // session_lecturers only orders the search — it no longer decides who exists.
    choosePage()->call('add', $this->stranger->lecturer_id);

    $pool = DB::table('teaching_assignments')->where([
        'lecturer_id' => $this->stranger->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'],
    ])->first();

    expect(slaRow($this->stranger->lecturer_id)->source)->toBe('search')
        ->and($pool->source)->toBe('student')
        // The upstream teaching list is left as upstream wrote it.
        ->and(DB::table('session_lecturers')->where('lecturer_id', $this->stranger->lecturer_id)->exists())->toBeFalse();
});

it('refuses an account that is not a lecturer, even with a lecturer row', function () {
    $this->stranger->user->forceFill(['role' => 'Admin'])->save();

    choosePage()->call('add', $this->stranger->lecturer_id);

    expect(slaRow($this->stranger->lecturer_id))->toBeNull()
        ->and(DB::table('student_lecturer_assignment_logs')->count())->toBe(0);
});

it('refuses a deactivated lecturer even from the pool', function () {
    $this->pooled->user->forceFill(['deactivated_at' => now()])->save();

    choosePage()->call('add', $this->pooled->lecturer_id);

    expect(slaRow($this->pooled->lecturer_id))->toBeNull();
});

it('stops at the per-course limit', function () {
    config(['evaluation.max_lecturers_per_course' => 1]);

    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('add', $this->teacher->lecturer_id);

    expect(slaRow($this->pooled->lecturer_id))->not->toBeNull()
        ->and(slaRow($this->teacher->lecturer_id))->toBeNull();
});

it('cannot add the same lecturer twice', function () {
    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('add', $this->pooled->lecturer_id);

    expect(DB::table('student_lecturer_assignments')->count())->toBe(1);
});

/* ------------------------------------------------------------ removing */

it('removes a lecturer, logs it, and drops the pool row a search pick created', function () {
    $page = choosePage();
    $page->call('add', $this->teacher->lecturer_id);
    $page->call('remove', $this->teacher->lecturer_id);

    expect(slaRow($this->teacher->lecturer_id))->toBeNull()
        ->and(DB::table('student_lecturer_assignment_logs')->where('action', 'remove')->count())->toBe(1)
        ->and(DB::table('teaching_assignments')->where('lecturer_id', $this->teacher->lecturer_id)->exists())->toBeFalse();
});

it('never removes the CLiC pool row when a pool pick is removed', function () {
    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('remove', $this->pooled->lecturer_id);

    expect(DB::table('teaching_assignments')->where('lecturer_id', $this->pooled->lecturer_id)->exists())->toBeTrue();
});

it('cannot remove a lecturer the student already evaluated', function () {
    choosePage()->call('add', $this->pooled->lecturer_id);

    DB::table('evaluation')->insert([
        'student_id' => $this->student->student_id, 'question_id' => 1, 'course_id' => $this->world['course_id'],
        'lecturer_id' => $this->pooled->lecturer_id, 'academic_sessions_id' => $this->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);

    choosePage()->call('remove', $this->pooled->lecturer_id);

    expect(slaRow($this->pooled->lecturer_id))->not->toBeNull();
});

/* ------------------------------------------------------------ who / when */

it('refuses a course the student is not enrolled in', function () {
    $other = DB::table('courses')->insertGetId(['course_code' => 'PBIM9999', 'course_name' => 'NOT MINE', 'credit_hours' => 3]);

    $this->actingAs($this->student->user)
        ->get(route('student.chooselecturers', ['course_id' => $other]))
        ->assertForbidden();
});

it('does not exist for a session that is not a student-selection session', function () {
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['student_selection' => false]);

    $this->actingAs($this->student->user)
        ->get(route('student.chooselecturers', ['course_id' => $this->world['course_id']]))
        ->assertForbidden();
});

it('refuses changes while evaluation is closed', function () {
    $page = choosePage();

    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['evaluation_open' => 'N']);

    $page->call('add', $this->pooled->lecturer_id);

    expect(slaRow($this->pooled->lecturer_id))->toBeNull();
});

it('keeps another role out of the page', function () {
    $response = $this->actingAs($this->pooled->user)
        ->get(route('student.chooselecturers', ['course_id' => $this->world['course_id']]));

    // StudentMiddleware either redirects or refuses — never shows the page.
    expect($response->isRedirect() || $response->status() === 403)->toBeTrue();
});

it('does not let the browser change the course or session', function (string $property) {
    expect(fn () => choosePage()->set($property, 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
})->with(['courseId', 'sessionId']);

/* ------------------------------------------------------------ the search */

it('finds a lecturer who is not on this session\'s teaching list', function () {
    expect(LecturerSelection::search('1271', 'STRANGER')->pluck('lecturer_id')->all())->toBe([$this->stranger->lecturer_id])
        ->and(LecturerSelection::search('1271', 'SEARCHABLE')->pluck('lecturer_id')->all())->toBe([$this->teacher->lecturer_id]);
});

it('lists lecturers teaching this session first, then the rest by name', function () {
    // All three are in the world's faculty; only the teacher is in session_lecturers.
    $ids = LecturerSelection::search('1271', '', [], $this->world['faculty_id'])->pluck('lecturer_id')->all();

    expect($ids)->toBe([$this->teacher->lecturer_id, $this->pooled->lecturer_id, $this->stranger->lecturer_id]);
});

it('leaves deactivated accounts and other roles out of the search', function () {
    $this->stranger->user->forceFill(['deactivated_at' => now()])->save();
    $this->teacher->user->forceFill(['role' => 'Admin'])->save();

    expect(LecturerSelection::search('1271', 'STRANGER'))->toBeEmpty()
        ->and(LecturerSelection::search('1271', 'SEARCHABLE'))->toBeEmpty();
});

it('tells the student when a name search shows only the first results', function () {
    foreach (range(1, LecturerSelection::SEARCH_LIMIT + 1) as $n) {
        $l = qaLecturer($this->world, (string) (5000 + $n));
        $l->user->forceFill(['name' => sprintf('DR CROWD %02d', $n)])->save();
    }

    choosePage()
        ->set('search', 'CROWD')
        ->assertSeeText('Showing the first ' . LecturerSelection::SEARCH_LIMIT . '.');
});

it('treats % and _ in the search as plain letters', function () {
    expect(LecturerSelection::search('1271', '%%%'))->toBeEmpty()
        ->and(LecturerSelection::search('1271', '___'))->toBeEmpty();
});

it('does not suggest one student\'s search pick to other students', function () {
    choosePage()->call('add', $this->teacher->lecturer_id);

    $suggestions = LecturerSelection::pool($this->world['course_id'], $this->world['session_id'])->pluck('lecturer_id')->all();

    expect($suggestions)->toBe([$this->pooled->lecturer_id]);
});

/* ------------------------------------------------------------ 13 Nov changes */

it('shows each lecturer\'s faculty name, not its code', function () {
    choosePage()
        ->assertSeeText('FACULTY OF EDUCATION')
        ->assertDontSeeText('S7');
});

it('still lets a student add a lecturer after evaluating another one in the course', function () {
    // The rule: an evaluation locks THAT choice (it cannot be removed), not the
    // course — a student who forgot a lecturer can still add them while the
    // evaluation window is open.
    choosePage()->call('add', $this->pooled->lecturer_id);

    DB::table('evaluation')->insert([
        'student_id' => $this->student->student_id, 'question_id' => 1, 'course_id' => $this->world['course_id'],
        'lecturer_id' => $this->pooled->lecturer_id, 'academic_sessions_id' => $this->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);

    choosePage()->call('add', $this->teacher->lecturer_id);

    expect(slaRow($this->teacher->lecturer_id))->not->toBeNull();
});

it('shows "Add or change lecturers" once per course on the dashboard', function () {
    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('add', $this->teacher->lecturer_id);

    $html = $this->actingAs($this->student->user)
        ->get(route('student.evaluatelist'))
        ->assertOk()
        ->getContent();

    // Two lecturers on the course, but the link appears once in the desktop
    // table and once in the phone cards — it belongs to the course, never to
    // a lecturer.
    expect(substr_count($html, 'Add or change lecturers'))->toBe(2);
});

/* ------------------------------------------------------------ 13 Nov: course cards */

function markEvaluated(int $lecturerId): void
{
    DB::table('evaluation')->insert([
        'student_id' => test()->student->student_id, 'question_id' => 1, 'course_id' => test()->world['course_id'],
        'lecturer_id' => $lecturerId, 'academic_sessions_id' => test()->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);
}

function coursesPage()
{
    return Livewire::actingAs(test()->student->user)->test(EvaluateList::class);
}

it('lists a course once, with every chosen lecturer inside it', function () {
    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('add', $this->teacher->lecturer_id);

    $courses = coursesPage()->viewData('courses');

    expect($courses)->toHaveCount(1)
        ->and($courses->first()['lecturers']->pluck('lecturer_id')->all())
        ->toEqualCanonicalizing([$this->pooled->lecturer_id, $this->teacher->lecturer_id]);
});

it('counts progress per course, so choosing another lecturer does not add to the total', function () {
    coursesPage()->assertSeeText('0 of 1 course done');

    $page = choosePage();
    $page->call('add', $this->pooled->lecturer_id);
    $page->call('add', $this->teacher->lecturer_id);

    // Two lecturers chosen: still one course to finish, not "0 of 2".
    coursesPage()->assertSeeText('0 of 1 course done');

    markEvaluated($this->pooled->lecturer_id);
    markEvaluated($this->teacher->lecturer_id);

    coursesPage()->assertSeeText('1 of 1 course done');
});

it('gives each course one state: to choose, to evaluate, or completed', function () {
    expect(coursesPage()->viewData('courses')->first()['state'])->toBe(EvaluateList::CHOOSE);

    choosePage()->call('add', $this->pooled->lecturer_id);
    expect(coursesPage()->viewData('courses')->first()['state'])->toBe(EvaluateList::TODO);

    markEvaluated($this->pooled->lecturer_id);
    expect(coursesPage()->viewData('courses')->first()['state'])->toBe(EvaluateList::DONE);
});

it('lists courses that still need the student before completed ones', function () {
    // A second course, already finished; it sorts after the course still to choose.
    $doneCourse = DB::table('courses')->insertGetId(['course_code' => 'AAAA1013', 'course_name' => 'ALREADY DONE', 'credit_hours' => 3]);
    DB::table('subject_enrollment')->insert([
        'student_id' => $this->student->student_id, 'course_id' => $doneCourse,
        'academic_sessions_id' => $this->world['session_id'],
    ]);
    DB::table('student_lecturer_assignments')->insert([
        'student_id' => $this->student->student_id, 'lecturer_id' => $this->pooled->lecturer_id,
        'course_id' => $doneCourse, 'academic_sessions_id' => $this->world['session_id'],
        'source' => 'pool', 'chosen_at' => now(),
    ]);
    DB::table('evaluation')->insert([
        'student_id' => $this->student->student_id, 'question_id' => 1, 'course_id' => $doneCourse,
        'lecturer_id' => $this->pooled->lecturer_id, 'academic_sessions_id' => $this->world['session_id'],
        'score' => 4, 'evaluated_at' => now(),
    ]);

    // AAAA1013 would come first alphabetically; state wins over course code.
    expect(coursesPage()->viewData('courses')->pluck('code')->all())->toBe(['PBIM3073', 'AAAA1013']);
});

it('hides "Add or change lecturers" once the course is full and fully evaluated', function () {
    config(['evaluation.max_lecturers_per_course' => 1]);

    choosePage()->call('add', $this->pooled->lecturer_id);
    expect(coursesPage()->viewData('courses')->first()['can_change'])->toBeTrue();   // can still remove

    markEvaluated($this->pooled->lecturer_id);
    expect(coursesPage()->viewData('courses')->first()['can_change'])->toBeFalse();  // nothing left to add or undo
});

it('does not show the student how a lecturer was found', function () {
    choosePage()
        ->call('add', $this->teacher->lecturer_id)
        ->assertSeeText('DR SEARCHABLE TEACHER')
        ->assertDontSeeText('found by search');
});

it('says the suggestions are used up, not missing, once every pool lecturer is chosen', function () {
    choosePage()
        ->call('add', $this->pooled->lecturer_id)
        ->assertSeeText('You have chosen everyone listed for this course.')
        ->assertDontSeeText('No suggestions for this course.');
});

it('still says there are no suggestions when the course has no pool', function () {
    DB::table('teaching_assignments')->delete();

    choosePage()
        ->assertSeeText('No suggestions for this course.')
        ->assertDontSeeText('You have chosen everyone listed');
});

it('tells the student when the limit is reached instead of hiding the choices silently', function () {
    config(['evaluation.max_lecturers_per_course' => 1]);

    choosePage()
        ->call('add', $this->pooled->lecturer_id)
        ->assertSeeText('You have chosen the maximum of 1 lecturer.');
});

/* ------------------------------------------------------------ 1 Dec: ticks follow the server */

/*
| UAT: "Remove" deleted the choice but left its box ticked. The ticked boxes are
| now bound to $poolTicked / $foundTicked (wire:model on each Flux group), and
| the server rewrites them after every add / remove, so the boxes always show
| what is saved.
*/

it('unticks the box when the Remove button is used', function () {
    $id = (string) $this->pooled->lecturer_id;

    choosePage()
        ->call('add', $this->pooled->lecturer_id)
        ->assertSet('poolTicked', [$id])
        ->call('remove', $this->pooled->lecturer_id)
        ->assertSet('poolTicked', []);

    expect(slaRow($this->pooled->lecturer_id))->toBeNull();
});

it('adds a lecturer when their box is ticked and removes them when it is unticked', function () {
    $id   = (string) $this->pooled->lecturer_id;
    $page = choosePage()->set('poolTicked', [$id]);

    expect(slaRow($this->pooled->lecturer_id)->source)->toBe('pool');

    $page->set('poolTicked', []);

    expect(slaRow($this->pooled->lecturer_id))->toBeNull();
});

it('ticks and unticks search results the same way', function () {
    $id   = (string) $this->stranger->lecturer_id;
    $page = choosePage()->set('search', 'STRANGER')->set('foundTicked', [$id]);

    expect(slaRow($this->stranger->lecturer_id)->source)->toBe('search');

    $page->call('remove', $this->stranger->lecturer_id)->assertSet('foundTicked', []);
});

it('ignores ticks for lecturers that box group does not show', function () {
    // Client-writable: the stranger is not in the course's pool, so a forged
    // tick in the pool group does nothing — and the box list is reset.
    choosePage()
        ->set('poolTicked', [(string) $this->stranger->lecturer_id, 'x OR 1=1'])
        ->assertSet('poolTicked', []);

    expect(slaRow($this->stranger->lecturer_id))->toBeNull();
});

it('does not tick a box the server refused', function () {
    config(['evaluation.max_lecturers_per_course' => 1]);

    $page = choosePage()->call('add', $this->pooled->lecturer_id);

    // Full: ticking a second lecturer in the search is refused, and its box drops back.
    $page->set('search', 'SEARCHABLE')
        ->set('foundTicked', [(string) $this->teacher->lecturer_id])
        ->assertSet('foundTicked', [(string) $this->pooled->lecturer_id]);

    expect(slaRow($this->teacher->lecturer_id))->toBeNull();
});
