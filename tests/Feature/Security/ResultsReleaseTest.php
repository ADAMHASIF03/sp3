<?php

use App\Jobs\ExportReportPdf;
use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Livewire\Lecturer\DepartmentReportList;
use App\Livewire\Lecturer\FacultyReportList;
use App\Livewire\Lecturer\LecturerDashboard;
use App\Livewire\Lecturer\SubjectScore;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Lecturer;
use App\Support\DepartmentReportQuery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | Results release (audit F1, 25 Nov 2026).
 |
 | Lecturers see their evaluation scores only after an admin releases the
 | session's results (normally after week 14). Until then the lecturer gets
 | response counts only: no averages, no per-question scores, no PDF. This
 | replaces a respondent minimum, which would have hidden courses with one or
 | two students for ever.
 |
 | The switch is academic_sessions.results_released_at: set by an admin from
 | the Academic Sessions page, never mass-assignable.
 */

/** One student evaluates the teacher on all 12 questions with the same score. */
function relRespond(array $world, Lecturer $lecturer, int $score): void
{
    $student = qaStudent($world, strtoupper(uniqid('R')));
    qaEnrol($student, $lecturer, $world);

    foreach (range(1, 12) as $q) {
        DB::table('evaluation')->insert([
            'student_id' => $student->student_id, 'question_id' => $q, 'course_id' => $world['course_id'],
            'lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $world['session_id'],
            'score' => $score, 'evaluated_at' => now(),
        ]);
    }
}

function relScorePage(object $t)
{
    return Livewire::actingAs($t->teacher->user)->test(SubjectScore::class, [
        'course_id' => $t->world['course_id'], 'academic_sessions_id' => $t->world['session_id'],
    ]);
}

function relSetup(object $t, bool $released): void
{
    Queue::fake();

    $t->world = qaWorld(['results_released_at' => $released ? now() : null]);
    $t->teacher = qaLecturer($t->world, '1454')->load('user');
}

/* ------------------------------------------------------------ while hidden */

it('shows the lecturer no scores on the course page while results are hidden', function () {
    relSetup($this, released: false);
    relRespond($this->world, $this->teacher, 4);

    $page = relScorePage($this);

    expect(collect($page->get('evaluationSummary')))->toBeEmpty()
        ->and($page->get('overallStats')['total_score'] ?? null)->toBeNull()
        ->and($page->get('overallStats')['overall_average'] ?? null)->toBeNull()
        ->and($page->get('overallStats')['total_students'])->toBe(1);

    $page->assertSet('resultsHidden', true)
        ->assertSee('not been released');
});

it('refuses the PDF export while results are hidden', function () {
    relSetup($this, released: false);
    relRespond($this->world, $this->teacher, 4);

    relScorePage($this)->call('exportToPdf')->assertSet('exportId', null);

    Queue::assertNothingPushed();
});

it('refuses the export if an admin hides results after the page was opened', function () {
    relSetup($this, released: true);
    relRespond($this->world, $this->teacher, 4);

    $page = relScorePage($this);

    AcademicSession::whereKey($this->world['session_id'])->update(['results_released_at' => null]);

    $page->call('exportToPdf')->assertSet('exportId', null);

    Queue::assertNothingPushed();
});

it('shows no scores on the dashboard while results are hidden', function () {
    relSetup($this, released: false);
    foreach (range(1, 5) as $_) {
        relRespond($this->world, $this->teacher, 4);
    }

    $page = Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class);
    $session = $page->viewData('sessions')->first();

    expect($session->my_average)->toBeNull()
        ->and($session->vs_department)->toBeNull()
        ->and($session->courses->every(fn ($row) => $row->show_score === false))->toBeTrue()
        // Response counts are progress, not scores: still shown.
        ->and($session->completed)->toBe(5);

    $page->assertSee('not released');
});

/* ------------------------------------------------------------ once released */

it('shows the lecturer their scores once results are released, even for one respondent', function () {
    relSetup($this, released: true);
    relRespond($this->world, $this->teacher, 4);

    $page = relScorePage($this);

    expect(collect($page->get('evaluationSummary')))->toHaveCount(12)
        ->and((float) $page->get('overallStats')['overall_average'])->toBe(4.0);

    $page->assertSet('resultsHidden', false);
});

it('lets the lecturer export once results are released', function () {
    relSetup($this, released: true);
    relRespond($this->world, $this->teacher, 4);

    relScorePage($this)->call('exportToPdf');

    Queue::assertPushed(ExportReportPdf::class);
});

it('shows dashboard scores once results are released', function () {
    relSetup($this, released: true);
    foreach (range(1, 5) as $_) {
        relRespond($this->world, $this->teacher, 4);
    }

    $session = Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class)
        ->viewData('sessions')->first();

    expect($session->my_average)->not->toBeNull()
        ->and($session->courses->first()->show_score)->toBeTrue();
});

/* ------------------------------------------------------------ the switch */

it('lets an admin release and hide a session\'s results', function () {
    relSetup($this, released: false);
    $id = $this->world['session_id'];

    Livewire::actingAs(qaUser('Admin'))->test(AcademicSessionList::class)
        ->call('confirmReleaseResults', $id)
        ->assertSet('selectedId', $id)
        ->call('releaseSelectedResults');

    expect(AcademicSession::find($id)->resultsReleased())->toBeTrue();

    Livewire::actingAs(qaUser('Admin'))->test(AcademicSessionList::class)
        ->call('hideResults', $id);

    expect(AcademicSession::find($id)->resultsReleased())->toBeFalse();
});

it('does not let a non-admin release or hide results', function (string $role) {
    relSetup($this, released: false);
    $id = $this->world['session_id'];
    $user = qaUser($role);

    Livewire::actingAs($user)->test(AcademicSessionList::class)
        ->call('confirmReleaseResults', $id)
        ->assertForbidden();

    Livewire::actingAs($user)->test(AcademicSessionList::class)
        ->call('hideResults', $id)
        ->assertForbidden();

    expect(AcademicSession::find($id)->resultsReleased())->toBeFalse();
})->with(['Lecturer', 'Student']);

it('does not let the client choose which session gets released', function () {
    relSetup($this, released: false);

    Livewire::actingAs(qaUser('Admin'))->test(AcademicSessionList::class)
        ->set('selectedId', $this->world['session_id']);
})->throws(CannotUpdateLockedPropertyException::class);

it('never accepts the release time through mass assignment', function () {
    $session = (new AcademicSession)->fill(['results_released_at' => now()]);

    expect($session->results_released_at)->toBeNull();
});

it('shows a course score on the dashboard from one respondent once results are released', function () {
    relSetup($this, released: true);
    relRespond($this->world, $this->teacher, 4); // 4/5 → 48.00/60

    $page = Livewire::actingAs($this->teacher->user)->test(LecturerDashboard::class);

    expect($page->viewData('sessions')->first()->courses->first()->show_score)->toBeTrue();

    $page->assertSee('48.00')->assertDontSee('Score withheld');
});

/* ------------------------------------------------- head of department, dean */

/**
 * The teacher is appointed Head of Department of the world's department and
 * also teaches; a colleague in the same department teaches too. Both have
 * one respondent. A second lecturer is the faculty's report viewer (dean).
 */
function relManagement(object $t, bool $released): void
{
    relSetup($t, released: $released);

    DB::table('departments')->where('department_id', $t->world['department_id'])
        ->update(['head_lecturer_id' => $t->teacher->lecturer_id]);

    $t->colleague = qaLecturer($t->world, '2002')->load('user');
    $t->dean = qaLecturer($t->world, '3003')->load('user');
    $t->dean->forceFill(['can_view_faculty_reports' => true])->save();

    relRespond($t->world, $t->teacher, 4);
    relRespond($t->world, $t->colleague, 3);
}

function relReportUrl(string $route, object $t, Lecturer $of): string
{
    return route($route, [$of->lecturer_id, $t->world['course_id'], $t->world['session_id']]);
}

it('shows the head of department no rows for a hidden session, not even their own', function () {
    relManagement($this, released: false);
    $department = Department::find($this->world['department_id']);

    expect(DepartmentReportQuery::rows($department, $this->world['session_id'])->get())->toBeEmpty();

    $page = Livewire::actingAs($this->teacher->user)->test(DepartmentReportList::class);

    expect($page->viewData('academicSessions'))->toBeEmpty()
        ->and($page->viewData('summary')['average'])->toBeNull();
});

it('refuses the head of department a single report from a hidden session', function () {
    relManagement($this, released: false);

    foreach ([$this->colleague, $this->teacher] as $whose) {
        $this->actingAs($this->teacher->user)
            ->get(relReportUrl('lecturer.department-report.view', $this, $whose))
            ->assertForbidden();
    }
});

it('shows the head of department the reports once results are released', function () {
    relManagement($this, released: true);
    $department = Department::find($this->world['department_id']);

    expect(DepartmentReportQuery::rows($department, $this->world['session_id'])->get())->toHaveCount(2);

    $this->actingAs($this->teacher->user)
        ->get(relReportUrl('lecturer.department-report.view', $this, $this->colleague))
        ->assertOk();
});

it('shows the dean no rows and no single report for a hidden session', function () {
    relManagement($this, released: false);

    $page = Livewire::actingAs($this->dean->user)->test(FacultyReportList::class);

    expect($page->viewData('reportData'))->toBeEmpty()
        ->and($page->viewData('academicSessions'))->toBeEmpty();

    $this->actingAs($this->dean->user)
        ->get(relReportUrl('lecturer.faculty-report.view', $this, $this->colleague))
        ->assertForbidden();
});

it('shows the dean the reports once results are released', function () {
    relManagement($this, released: true);

    expect(Livewire::actingAs($this->dean->user)->test(FacultyReportList::class)->viewData('reportData'))
        ->toHaveCount(2);

    $this->actingAs($this->dean->user)
        ->get(relReportUrl('lecturer.faculty-report.view', $this, $this->colleague))
        ->assertOk();
});
