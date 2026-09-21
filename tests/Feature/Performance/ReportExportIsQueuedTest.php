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
 * expects a dispatch needs the guard satisfied. Rather than seed a full
 * evaluation set, set overallStats directly — this test is about the queue
 * boundary, not about scoring (EvaluationScoringTest covers that).
 */
function reportComponentWithRespondents(object $test)
{
    return Livewire::actingAs($test->admin)
        ->test(ViewReport::class, [
            'lecturer_id'          => $test->lecturer->lecturer_id,
            'course_id'            => $test->course->course_id,
            'academic_sessions_id' => $test->session->academic_sessions_id,
        ])
        ->set('overallStats', [
            'total_students'    => 12,
            'enrolled_students' => 20,
            'total_score'       => 42,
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
        ->set('overallStats', ['total_students' => 0, 'enrolled_students' => 20])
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
