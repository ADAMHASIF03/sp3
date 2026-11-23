<?php

use App\Jobs\ExportReportPdf;
use App\Livewire\Admin\Report\ReportList;
use App\Livewire\Admin\Report\ReportTable;
use App\Livewire\Admin\Report\ViewReport;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Reports, rebuilt 23 Nov 2026 the same way as the HOD report:
 |
 |  - ReportList (page) owns the session / faculty / department selectors,
 |    the summary cards and both PDF exports. It opens on the active session.
 |    The three selectors are client-writable: only values the page offers
 |    are used.
 |  - ReportTable (PowerGrid) lists the rows for exactly what the page chose:
 |    sessionId / facultyId / departmentId are #[Locked], set by the page.
 |    Its row menu only dispatches "export this row" to the page.
 |  - ViewReport (one report) is admin only and its three ids are #[Locked].
 |  - Every export stays queued (AllExportsAreQueuedTest).
 */

function rpAssignment(array $world, Lecturer $lecturer, ?int $courseId = null): Teaching_Assigment
{
    return Teaching_Assigment::create([
        'lecturer_id'          => $lecturer->lecturer_id,
        'course_id'            => $courseId ?? $world['course_id'],
        'academic_sessions_id' => $world['session_id'],
    ]);
}

function rpEvaluate(array $world, Teaching_Assigment $a, int $score = 4): void
{
    $student = qaStudent($world, strtoupper(uniqid('R')));

    foreach (range(1, 12) as $q) {
        DB::table('evaluation')->insert([
            'student_id' => $student->student_id, 'question_id' => $q, 'course_id' => $a->course_id,
            'lecturer_id' => $a->lecturer_id, 'academic_sessions_id' => $a->academic_sessions_id,
            'score' => $score, 'evaluated_at' => now(),
        ]);
    }
}

beforeEach(function () {
    $this->world = qaWorld();
    $this->admin = qaUser('Admin');

    $this->lecturer = qaLecturer($this->world, '1454')->load('user');
    $this->scored   = rpAssignment($this->world, $this->lecturer);
    rpEvaluate($this->world, $this->scored);

    // Second lecturer in ANOTHER faculty, no respondents yet.
    $this->otherFaculty = DB::table('faculty')->insertGetId(['faculty_code' => 'FSK', 'faculty_name' => 'FAKULTI SAINS KOMPUTER']);
    $this->otherDept    = DB::table('departments')->insertGetId([
        'faculty_id' => $this->otherFaculty, 'code' => 'JSK', 'name' => 'JABATAN SAINS KOMPUTER',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->other = Lecturer::create([
        'staff_number' => '2222', 'users_id' => qaUser('Lecturer')->id,
        'faculty_id' => $this->otherFaculty, 'department_id' => $this->otherDept,
    ])->load('user');
    $courseId = DB::table('courses')->insertGetId(['course_code' => 'CSC1000', 'course_name' => 'PENGATURCARAAN', 'credit_hours' => 3]);
    $this->unscored = rpAssignment($this->world, $this->other, $courseId);
});

/* ============================================================ ReportTable */

it('forbids non-admins from loading the report table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(ReportTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

it('lists reports with score, level and "no respondent"', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id']])
        ->assertSee($this->lecturer->user->name)
        ->assertSee('PBIM3073')
        ->assertSee('48.00')                // 4/5 × 60
        ->assertSee($this->other->user->name)
        ->assertSee('No respondent');
});

it('lists only the faculty and department the page chose', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id'], 'facultyId' => $this->otherFaculty])
        ->assertSee($this->other->user->name)
        ->assertDontSee($this->lecturer->user->name);

    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id'], 'departmentId' => $this->world['department_id']])
        ->assertSee($this->lecturer->user->name)
        ->assertDontSee($this->other->user->name);
});

it('does not let the browser change the scope the page chose', function (string $prop) {
    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id'], 'facultyId' => $this->otherFaculty])
        ->set($prop, 999);
})->with(['sessionId', 'facultyId', 'departmentId'])
  ->throws(CannotUpdateLockedPropertyException::class);

it('shows only reports with no respondent from the summary card', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id']])
        ->dispatch('admin-report-quick-filter', filter: 'no-respondent')
        ->assertSee($this->other->user->name)
        ->assertDontSee($this->lecturer->user->name);
});

it('caps the page size to the sizes the table offers', function () {
    // Moved from SecurityHardeningTest: the page size now lives in the table.
    $table = Livewire::actingAs($this->admin)
        ->test(ReportTable::class)
        ->set('setUp.footer.perPage', 100000);

    expect(data_get($table->get('setUp'), 'footer.perPage'))->toBe(10);
});

it('sends row exports to the page instead of exporting itself', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportTable::class, ['sessionId' => $this->world['session_id']])
        ->assertSeeHtml('report-export-row')
        ->assertSeeHtml(route('admin.report.view', [
            'lecturer_id' => $this->lecturer->lecturer_id,
            'course_id' => $this->world['course_id'],
            'academic_sessions_id' => $this->world['session_id'],
        ]));
});

/* ============================================================ ReportList */

it('shows the report table to an admin and not to anyone else', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->assertSeeLivewire(ReportTable::class);

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(ReportList::class)
        ->assertDontSeeLivewire(ReportTable::class);
});

it('opens on the active session', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->assertSet('academicSessionFilter', (string) $this->world['session_id']);
});

it('summarises the chosen scope', function () {
    $summary = Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->viewData('summary');

    expect($summary['courses_total'])->toBe(2)
        ->and($summary['courses_scored'])->toBe(1)
        ->and(round($summary['average'], 2))->toBe(48.0);
});

it('ignores a department that is not in the chosen faculty', function () {
    $page = Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->set('facultyFilter', (string) $this->world['faculty_id'])
        ->set('departmentFilter', (string) $this->otherDept);

    expect($page->viewData('facultyId'))->toBe($this->world['faculty_id'])
        ->and($page->viewData('departmentId'))->toBeNull();
});

it('ignores selector values it does not offer', function (string $prop, string $value, string $viewKey) {
    $page = Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->set($prop, $value)
        ->assertOk();

    expect($page->viewData($viewKey))->toBeNull();
})->with([
    'faculty, injection'            => ['facultyFilter', '1 OR 1=1', 'facultyId'],
    'faculty, unknown'              => ['facultyFilter', '999999', 'facultyId'],
    'session, unknown'              => ['academicSessionFilter', '999999', 'sessionId'],
    'department, no faculty chosen' => ['departmentFilter', '1', 'departmentId'],
]);

it('forbids a non-admin from exporting one report', function () {
    Queue::fake();

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(ReportList::class)
        ->call('exportToPdf', $this->scored->id)
        ->assertForbidden();

    Queue::assertNotPushed(ExportReportPdf::class);
});

it('forbids a non-admin from exporting the list', function () {
    Queue::fake();

    Livewire::actingAs(qaUser('Lecturer'))
        ->test(ReportList::class)
        ->set('facultyFilter', (string) $this->world['faculty_id'])
        ->call('exportListToPdf')
        ->assertForbidden();

    Queue::assertNotPushed(ExportReportPdf::class);
});

/* ============================================================ ViewReport */

function reportPage(object $t)
{
    return Livewire::test(ViewReport::class, [
        'lecturer_id' => $t->lecturer->lecturer_id,
        'course_id' => $t->world['course_id'],
        'academic_sessions_id' => $t->world['session_id'],
    ]);
}

it('forbids non-admins from opening an admin report', function (string $role) {
    $this->actingAs(qaUser($role));

    reportPage($this)->assertForbidden();
})->with(['Lecturer', 'Student']);

it('does not let the browser switch which report is open', function (string $prop) {
    $this->actingAs($this->admin);

    reportPage($this)->set($prop, 999);
})->with(['lecturer_id', 'course_id', 'academic_sessions_id'])
  ->throws(CannotUpdateLockedPropertyException::class);

it('shows the lecturer, course, session with its programme type, and the score', function () {
    $this->actingAs($this->admin);

    reportPage($this)
        ->assertSee($this->lecturer->user->name)
        ->assertSee('PBIM3073')
        ->assertSee('Semester 1 · 2026/2027')
        ->assertSee('DIPLOMA')
        ->assertSee('48');
});
