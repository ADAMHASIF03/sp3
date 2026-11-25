<?php

/**
 * Every PDF export goes through the `reports` queue — none render inline.
 *
 * CLAUDE.md: "Browsershot NEVER runs in a web request. Always a queued job on
 * the reports queue."
 *
 * ReportExportIsQueuedTest covers Admin\ViewReport. This file covers the five
 * call sites that still rendered inline: SubjectScore, Admin\ReportList (row and
 * list), FacultyReportList and DepartmentReportList. Against the old code every
 * "queues" test below fails — nothing is dispatched, and ReportPdf launches
 * Chromium inside the request instead.
 */

use App\Jobs\ExportReportPdf;
use App\Livewire\Admin\Report\ReportList;
use App\Livewire\Lecturer\DepartmentReportList;
use App\Livewire\Lecturer\FacultyReportList;
use App\Livewire\Lecturer\SubjectScore;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Evaluate;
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

function qxUser(string $role, array $lecturer = []): User
{
    $user = User::create(['name' => "{$role} " . uniqid(), 'email' => uniqid() . '@t.local', 'password' => 'x']);
    $user->forceFill(['role' => $role])->save();

    if ($role === 'Lecturer') {
        Lecturer::create(array_merge(['staff_number' => uniqid('S'), 'users_id' => $user->id], $lecturer));
    }

    return $user->fresh();
}

beforeEach(function () {
    Queue::fake();

    $this->faculty = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->dept    = Department::create(['faculty_id' => $this->faculty->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);

    $this->session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'ACT',
        'status' => 'Y', 'evaluation_open' => 'N',
    ]);
    // Results released, so the lecturer can export (hidden: ResultsReleaseTest).
    // Not fillable on purpose, hence forceFill.
    $this->session->forceFill(['results_released_at' => now()])->save();

    $this->course = Course::create(['course_code' => 'ACC101', 'course_name' => 'Perakaunan Asas', 'credit_hours' => 3]);

    $this->admin = qxUser('Admin');

    $this->teacher = qxUser('Lecturer', [
        'faculty_id'    => $this->faculty->faculty_id,
        'department_id' => $this->dept->department_id,
    ]);

    $this->assignment = Teaching_Assigment::create([
        'lecturer_id'          => $this->teacher->lecturer->lecturer_id,
        'course_id'            => $this->course->course_id,
        'academic_sessions_id' => $this->session->academic_sessions_id,
    ]);

    // One real respondent, so every component's "nobody responded" guard passes.
    Question::create(['question_id' => 1, 'question_text' => "1. Soalan\n1. Question", 'order_no' => 1]);

    $studentUser = qxUser('Student');
    $student     = Student::create(['users_id' => $studentUser->id, 'matric_number' => uniqid('M')]);

    // Raw insert: the evaluation table has no created_at/updated_at columns.
    DB::table('evaluation')->insert([
        'student_id'           => $student->student_id,
        'question_id'          => 1,
        'course_id'            => $this->course->course_id,
        'lecturer_id'          => $this->teacher->lecturer->lecturer_id,
        'academic_sessions_id' => $this->session->academic_sessions_id,
        'score'                => 4,
        'evaluated_at'         => now(),
    ]);
});

/* ------------------------------------------------------------ SubjectScore */

it('queues a lecturer exporting their own report', function () {
    Livewire::actingAs($this->teacher)
        ->test(SubjectScore::class, [
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ])
        ->call('exportToPdf')
        ->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->queue === ReportExport::QUEUE
        && $job->userId === $this->teacher->id
        // Every single-lecturer export uses the compact one-page view
        // (ExportsReportPdf::$exportView)
        && $job->view === 'pdf.lecturer-evaluation-report'
        && $job->landscape === false);
});

/* ---------------------------------------------------------- Admin ReportList */

it('queues the admin per-row export', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->call('exportToPdf', $this->assignment->id)
        ->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->queue === ReportExport::QUEUE
        // Per-row export is the same single-lecturer artefact as the detail
        // screens, so it uses the same one-page layout. The LIST export below
        // is a different report and stays on pdf.faculty-report-list.
        && $job->view === 'pdf.lecturer-evaluation-report'
        && $job->landscape === false);
});

it('refuses the admin per-row export when nobody has responded', function () {
    Evaluate::query()->delete();

    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->call('exportToPdf', $this->assignment->id)
        ->assertSet('exportId', null);

    Queue::assertNothingPushed();
});

it('queues the admin faculty list export in landscape', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->set('academicSessionFilter', $this->session->academic_sessions_id)
        ->set('facultyFilter', $this->faculty->faculty_id)
        ->call('exportListToPdf')
        ->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->queue === ReportExport::QUEUE
        && $job->view === 'pdf.faculty-report-list'
        && $job->landscape === true);
});

/* ------------------------------------------------------- FacultyReportList */

it('queues the faculty viewer list export in landscape', function () {
    $viewer = qxUser('Lecturer', ['faculty_id' => $this->faculty->faculty_id, 'can_view_faculty_reports' => true]);

    Livewire::actingAs($viewer)
        ->test(FacultyReportList::class)
        ->set('academicSessionFilter', $this->session->academic_sessions_id)
        ->call('exportListToPdf')
        ->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->view === 'pdf.faculty-report-list'
        && $job->landscape === true
        && $job->userId === $viewer->id);
});

/* ---------------------------------------------------- DepartmentReportList */

it('queues the KJ department list export in landscape', function () {
    $head = qxUser('Lecturer', ['faculty_id' => $this->faculty->faculty_id, 'department_id' => $this->dept->department_id]);
    DB::table('departments')->where('department_id', $this->dept->department_id)
        ->update(['head_lecturer_id' => $head->lecturer->lecturer_id]);

    Livewire::actingAs($head)
        ->test(DepartmentReportList::class)
        ->set('academicSessionFilter', $this->session->academic_sessions_id)
        ->call('exportListToPdf')
        ->assertSet('exportStatus', ReportExport::STATUS_QUEUED);

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->view === 'pdf.faculty-report-list'
        && $job->landscape === true);
});

/* -------------------------------------------------------- payload hygiene */

it('sends list rows to the queue as plain values, not Eloquent models', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->set('academicSessionFilter', $this->session->academic_sessions_id)
        ->set('facultyFilter', $this->faculty->faculty_id)
        ->call('exportListToPdf');

    Queue::assertPushed(ExportReportPdf::class, function (ExportReportPdf $job) {
        $row = $job->data['rows']->first();

        // The worker must not re-query or lazy-load: the PDF shows exactly what
        // the user saw, and the Redis payload stays small.
        return ! $row instanceof \Illuminate\Database\Eloquent\Model
            && $row->lecturer->user->name === $this->teacher->name
            && $row->course->course_code === 'ACC101'
            && (int) $row->respondent_count === 1;
    });
});

it('renders the list PDF view from the queued payload', function () {
    Livewire::actingAs($this->admin)
        ->test(ReportList::class)
        ->set('academicSessionFilter', $this->session->academic_sessions_id)
        ->set('facultyFilter', $this->faculty->faculty_id)
        ->call('exportListToPdf');

    Queue::assertPushed(ExportReportPdf::class, function (ExportReportPdf $job) {
        // Round-trip through serialize() exactly as Redis would, then render.
        $restored = unserialize(serialize($job));
        $html     = view($restored->view, $restored->data)->render();

        return str_contains($html, 'ACC101') && str_contains($html, $this->teacher->name);
    });
});

/* ----------------------------------------------------------- rate limiting */

it('rate limits exports per user', function () {
    $component = Livewire::actingAs($this->teacher)
        ->test(SubjectScore::class, [
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ]);

    // dismissExport() clears the in-flight guard, so only the limiter stops these.
    foreach (range(1, 8) as $_) {
        $component->call('exportToPdf')->call('dismissExport');
    }

    Queue::assertPushed(ExportReportPdf::class, ReportExport::MAX_PER_MINUTE);
});

it('does not let the browser clear the in-flight guard', function () {
    Livewire::actingAs($this->teacher)
        ->test(SubjectScore::class, [
            'course_id'            => $this->course->course_id,
            'academic_sessions_id' => $this->session->academic_sessions_id,
        ])
        ->call('exportToPdf')
        ->set('exportStatus', null);
})->throws(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

/* ------------------------------------------------------------ architecture */

arch('no Livewire component renders a PDF itself')
    ->expect('App\Livewire')
    ->not->toUse('App\Support\ReportPdf');

/* ------------------------------------------------------- queue settings */

it('lets a slow render finish before the queue hands it out again', function () {
    $job = new ExportReportPdf('id', 1, 'pdf.lecturer-evaluation-report', [], 'x.pdf');

    // If retry_after <= the job timeout, a render still running gets
    // re-dispatched: two Chromiums for one click.
    expect(config('queue.connections.redis.retry_after'))->toBeGreaterThan($job->timeout);
});
