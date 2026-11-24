<?php

/**
 * Guards the CLAUDE.md invariant:
 *
 *   "Browsershot NEVER runs in a web request. Always a queued job on the
 *    reports queue."
 *
 * WRITE-THE-FAILING-TEST-FIRST NOTE
 * ---------------------------------
 * Run this BEFORE applying the ExportsReportPdf trait. Against the old code,
 * exportToPdf() calls ReportPdf::fromHtml() inline and returns a streamed
 * download, so:
 *
 *   - "queues the export instead of rendering inline" FAILS
 *     (Queue::assertPushed finds nothing — nothing was ever dispatched)
 *   - "puts the job on the reports queue" FAILS for the same reason
 *
 * Both should pass after the change. If they pass before it, the test is
 * wrong, not the code.
 */

use App\Jobs\ExportReportPdf;
use App\Livewire\Admin\Report\ViewReport;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Question;
use App\Models\Student;
use App\Models\Teaching_Assigment;
use App\Models\User;
use App\Support\ReportExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    Queue::fake();

    $this->faculty = Faculty::create([
        'faculty_code' => 'FEPP',
        'faculty_name' => 'Fakulti Ekonomi',
    ]);

    $this->session = AcademicSession::create([
        'academic_year'   => '2026/2027',
        'term'            => 1,
        'session_code'    => 'ACT',
        'status'          => 'Y',
        'evaluation_open' => 'N',
    ]);

    $this->course = Course::create([
        'course_code'  => 'ACC101',
        'course_name'  => 'Perakaunan Asas',
        'credit_hours' => 3,
    ]);

    $this->admin = User::create([
        'name'     => 'Admin ' . uniqid(),
        'email'    => uniqid() . '@t.local',
        'password' => 'x',
    ]);
    $this->admin->forceFill(['role' => 'Admin'])->save();

    $lecturerUser = User::create([
        'name'     => 'Lecturer ' . uniqid(),
        'email'    => uniqid() . '@t.local',
        'password' => 'x',
    ]);
    $lecturerUser->forceFill(['role' => 'Lecturer'])->save();

    $this->lecturer = Lecturer::create([
        'staff_number' => uniqid('S'),
        'users_id'     => $lecturerUser->id,
        'faculty_id'   => $this->faculty->faculty_id,
    ]);

    Teaching_Assigment::create([
        'lecturer_id'          => $this->lecturer->lecturer_id,
        'course_id'            => $this->course->course_id,
        'academic_sessions_id' => $this->session->academic_sessions_id,
    ]);
});

/**
 * The component refuses to export with no respondents, so every test that
 * expects a dispatch needs one real submission. (Until 23 Nov 2026 this set
 * overallStats from the "browser" instead; those figures are now #[Locked] and
 * re-read from the database on export — ReportFiguresIntegrityTest.)
 */
function reportComponentWithRespondents(object $test)
{
    Question::firstOrCreate(['question_id' => 1], ['question_text' => "1. Soalan\n1. Question", 'order_no' => 1]);

    $studentUser = User::create(['name' => 'Student ' . uniqid(), 'email' => uniqid() . '@t.local', 'password' => 'x']);
    $studentUser->forceFill(['role' => 'Student'])->save();
    $student = Student::create(['users_id' => $studentUser->id, 'matric_number' => uniqid('M')]);

    // Raw insert: the evaluation table has no created_at/updated_at columns.
    DB::table('evaluation')->insert([
        'student_id'           => $student->student_id,
        'question_id'          => 1,
        'course_id'            => $test->course->course_id,
        'lecturer_id'          => $test->lecturer->lecturer_id,
        'academic_sessions_id' => $test->session->academic_sessions_id,
        'score'                => 4,
        'evaluated_at'         => now(),
    ]);

    return Livewire::actingAs($test->admin)
        ->test(ViewReport::class, [
            'lecturer_id'          => $test->lecturer->lecturer_id,
            'course_id'            => $test->course->course_id,
            'academic_sessions_id' => $test->session->academic_sessions_id,
        ]);
}

it('queues the export instead of rendering inline', function () {
    reportComponentWithRespondents($this)->call('exportToPdf');

    Queue::assertPushed(ExportReportPdf::class);
});

it('puts the job on the reports queue, not default', function () {
    reportComponentWithRespondents($this)->call('exportToPdf');

    Queue::assertPushed(
        ExportReportPdf::class,
        fn (ExportReportPdf $job) => $job->queue === ReportExport::QUEUE,
    );
});

it('marks the export queued and hands the id to the view', function () {
    $component = reportComponentWithRespondents($this)->call('exportToPdf');

    $exportId = $component->get('exportId');

    expect($exportId)->not->toBeNull()
        ->and(ReportExport::isValidId($exportId))->toBeTrue();

    $component->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    $record = ReportExport::find($exportId);

    expect($record)->not->toBeNull()
        ->and($record['user_id'])->toBe($this->admin->id)
        ->and($record['status'])->toBe(ReportExport::STATUS_QUEUED);
});

it('refuses to export when nobody has responded', function () {
    Livewire::actingAs($this->admin)
        ->test(ViewReport::class, [
            'lecturer_id'          => $this->lecturer->lecturer_id,
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ])
        // Nobody has submitted: no evaluation rows at all.
        ->call('exportToPdf')
        ->assertSet('exportId', null);

    Queue::assertNothingPushed();
});

it('does not queue a second render while one is in flight', function () {
    reportComponentWithRespondents($this)
        ->call('exportToPdf')
        ->call('exportToPdf');

    Queue::assertPushed(ExportReportPdf::class, 1);
});

it('keeps the report payload out of the component state', function () {
    // CLAUDE.md: no large arrays in Livewire public properties — they serialise
    // to the client on every request. The report data belongs in the job
    // payload, which goes to Redis, not to the browser.
    $component = reportComponentWithRespondents($this)->call('exportToPdf');

    expect($component->get('exportId'))->toBeString();

    foreach (['sectionRows', 'chartBars', 'reportData'] as $leaked) {
        expect(fn () => $component->get($leaked))->toThrow(Throwable::class);
    }
})->skip('Enable once the public property list is final.');
