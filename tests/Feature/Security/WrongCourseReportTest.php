<?php

use App\Livewire\Admin\ReportedCourse\ReportedCourseList;
use App\Livewire\Lecturer\LecturerDashboard;
use App\Models\Lecturer;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | "Not my course" (audit F2, option B, 25 Nov 2026).
 |
 | Students choose their own lecturers, and CLiC does not say who teaches
 | which group, so a course can be listed under a lecturer by mistake.
 |
 |  - The lecturer reports it from their dashboard ("Not my course"). Only a
 |    course students added them to (teaching_assignments.source = 'student'),
 |    only their own, only in an active session. They can withdraw it.
 |  - The admin reviews reported courses (Admin → Reported courses):
 |      Remove: the lecturer is taken off the course. Their teaching row, every
 |              student's choice of them for it, and every evaluation of them
 |              for it are DELETED (decided by the system owner). Each removed
 |              choice is written to student_lecturer_assignment_logs.
 |      Keep:   the report is cleared; nothing else changes.
 */

/** The teacher, added to a course by $students students, each of whom evaluated them. */
function wcrStudentAdded(array $world, Lecturer $teacher, int $students = 2): array
{
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $teacher->lecturer_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'], 'assigned_at' => now(), 'source' => 'student',
    ]);

    $ids = [];
    foreach (range(1, $students) as $_) {
        $student = qaStudent($world, strtoupper(uniqid('W')));
        $ids[] = $student->student_id;

        DB::table('student_lecturer_assignments')->insert([
            'student_id' => $student->student_id, 'lecturer_id' => $teacher->lecturer_id,
            'course_id' => $world['course_id'], 'academic_sessions_id' => $world['session_id'],
            'chosen_at' => now(), 'source' => 'search',
        ]);

        foreach (range(1, 12) as $q) {
            DB::table('evaluation')->insert([
                'student_id' => $student->student_id, 'question_id' => $q, 'course_id' => $world['course_id'],
                'lecturer_id' => $teacher->lecturer_id, 'academic_sessions_id' => $world['session_id'],
                'score' => 4, 'evaluated_at' => now(),
            ]);
        }
    }

    return $ids;
}

function wcrTeaching(array $world, Lecturer $lecturer)
{
    return DB::table('teaching_assignments')->where([
        'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'],
    ])->first();
}

/** Opening the confirm modal is the first check; a refused course stops there. */
function wcrConfirm(object $t, ?Lecturer $as = null)
{
    return Livewire::actingAs(($as ?? $t->teacher)->user)->test(LecturerDashboard::class)
        ->call('confirmReport', $t->world['course_id'], $t->world['session_id']);
}

function wcrReport(object $t, ?Lecturer $as = null)
{
    return Livewire::actingAs(($as ?? $t->teacher)->user)->test(LecturerDashboard::class)
        ->call('confirmReport', $t->world['course_id'], $t->world['session_id'])
        ->call('submitReport');
}

beforeEach(function () {
    $this->world = qaWorld(['student_selection' => true]);
    $this->teacher = qaLecturer($this->world, '1454')->load('user');
    $this->other = qaLecturer($this->world, '2002')->load('user');
});

/* ------------------------------------------------------------ lecturer */

it('lets a lecturer report a course students added them to', function () {
    wcrStudentAdded($this->world, $this->teacher);

    wcrReport($this)->assertHasNoErrors();

    $row = wcrTeaching($this->world, $this->teacher);
    expect($row->reported_at)->not->toBeNull()
        ->and((int) $row->reported_by_user_id)->toBe($this->teacher->user->id);
});

it('shows the lecturer the course is reported, and lets them withdraw it', function () {
    wcrStudentAdded($this->world, $this->teacher);
    wcrReport($this);

    Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->assertSee('Reported')
        ->call('withdrawReport', $this->world['course_id'], $this->world['session_id']);

    expect(wcrTeaching($this->world, $this->teacher)->reported_at)->toBeNull();
});

it('never lets a lecturer report another lecturer\'s course', function () {
    wcrStudentAdded($this->world, $this->other);

    wcrConfirm($this, as: $this->teacher)->assertForbidden();

    expect(wcrTeaching($this->world, $this->other)->reported_at)->toBeNull();
});

it('does not let a lecturer report a course from CLiC or the admin', function () {
    // Official pairing: teaching row with no 'student' source.
    qaEnrol(qaStudent($this->world, 'OFFICIAL1'), $this->teacher, $this->world);

    wcrConfirm($this)->assertForbidden();

    expect(wcrTeaching($this->world, $this->teacher)->reported_at)->toBeNull();
});

it('does not let a lecturer report a course in an inactive session', function () {
    wcrStudentAdded($this->world, $this->teacher);
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['status' => 'N']);

    wcrConfirm($this)->assertForbidden();

    expect(wcrTeaching($this->world, $this->teacher)->reported_at)->toBeNull();
});

it('does not let the browser choose which course gets reported', function () {
    Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->set('reportCourseId', $this->world['course_id']);
})->throws(CannotUpdateLockedPropertyException::class);

/* ------------------------------------------------------------ admin */

it('lists reported courses for the admin, and only reported ones', function () {
    wcrStudentAdded($this->world, $this->teacher);
    wcrStudentAdded($this->world, $this->other); // not reported
    wcrReport($this);

    $rows = Livewire::actingAs(qaUser('Admin'))->test(ReportedCourseList::class)->viewData('reports');

    expect($rows)->toHaveCount(1)
        ->and((int) $rows->first()->lecturer_id)->toBe($this->teacher->lecturer_id)
        ->and((int) $rows->first()->students)->toBe(2)
        ->and((int) $rows->first()->responses)->toBe(2);
});

it('lists reported courses in a fixed number of queries', function () {
    foreach (range(1, 5) as $i) {
        $lecturer = qaLecturer($this->world, (string) (3000 + $i))->load('user');
        wcrStudentAdded($this->world, $lecturer, 1);
        wcrReport($this, as: $lecturer);
    }

    $admin = qaUser('Admin');

    assertQueriesBelow(12, fn () => Livewire::actingAs($admin)->test(ReportedCourseList::class));
});

it('removes the lecturer from the course and deletes their evaluations for it', function () {
    $students = wcrStudentAdded($this->world, $this->teacher);
    wcrStudentAdded($this->world, $this->other); // same course, another lecturer: untouched
    wcrReport($this);
    $admin = qaUser('Admin');

    $id = wcrTeaching($this->world, $this->teacher)->id;

    Livewire::actingAs($admin)->test(ReportedCourseList::class)
        ->call('confirmRemove', $id)
        ->call('removeSelected');

    $mine = ['lecturer_id' => $this->teacher->lecturer_id, 'course_id' => $this->world['course_id'], 'academic_sessions_id' => $this->world['session_id']];
    $theirs = ['lecturer_id' => $this->other->lecturer_id] + $mine;

    expect(wcrTeaching($this->world, $this->teacher))->toBeNull()
        ->and(DB::table('student_lecturer_assignments')->where($mine)->count())->toBe(0)
        ->and(DB::table('evaluation')->where($mine)->count())->toBe(0)
        // The other lecturer on the same course keeps everything.
        ->and(wcrTeaching($this->world, $this->other))->not->toBeNull()
        ->and(DB::table('student_lecturer_assignments')->where($theirs)->count())->toBe(2)
        ->and(DB::table('evaluation')->where($theirs)->count())->toBe(24);

    // Every removed choice is in the selection log, with who removed it.
    $logs = DB::table('student_lecturer_assignment_logs')->where($mine)->where('action', 'remove')->get();
    expect($logs->pluck('student_id')->sort()->values()->all())->toBe(collect($students)->sort()->values()->all())
        ->and($logs->every(fn ($l) => (int) $l->users_id === $admin->id))->toBeTrue();
});

it('keeps the course when the admin keeps it, and clears the report', function () {
    wcrStudentAdded($this->world, $this->teacher);
    wcrReport($this);
    $id = wcrTeaching($this->world, $this->teacher)->id;

    Livewire::actingAs(qaUser('Admin'))->test(ReportedCourseList::class)->call('keep', $id);

    $row = wcrTeaching($this->world, $this->teacher);
    expect($row)->not->toBeNull()
        ->and($row->reported_at)->toBeNull()
        ->and(DB::table('evaluation')->where('lecturer_id', $this->teacher->lecturer_id)->count())->toBe(24);
});

it('never removes a course nobody reported', function () {
    wcrStudentAdded($this->world, $this->teacher);
    $id = wcrTeaching($this->world, $this->teacher)->id;

    Livewire::actingAs(qaUser('Admin'))->test(ReportedCourseList::class)
        ->call('confirmRemove', $id)
        ->assertNotFound();

    expect(wcrTeaching($this->world, $this->teacher))->not->toBeNull()
        ->and(DB::table('evaluation')->where('lecturer_id', $this->teacher->lecturer_id)->count())->toBe(24);
});

it('does not let a non-admin open the page or remove a course', function (string $role) {
    wcrStudentAdded($this->world, $this->teacher);
    wcrReport($this);
    $id = wcrTeaching($this->world, $this->teacher)->id;
    $user = qaUser($role);

    // The route's admin middleware turns them away...
    $this->actingAs($user)->get(route('admin.reported-courses'))->assertRedirect();

    // ...and the component checks again itself (every Livewire method is an endpoint).
    Livewire::actingAs($user)->test(ReportedCourseList::class)->assertForbidden();

    expect(wcrTeaching($this->world, $this->teacher))->not->toBeNull();
})->with(['Lecturer', 'Student']);

it('refuses the report step itself when no course was opened in the modal', function () {
    wcrStudentAdded($this->world, $this->teacher);

    Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->call('submitReport')
        ->assertForbidden();

    expect(wcrTeaching($this->world, $this->teacher)->reported_at)->toBeNull();
});
