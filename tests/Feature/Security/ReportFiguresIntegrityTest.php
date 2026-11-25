<?php

use App\Jobs\ExportReportPdf;
use App\Livewire\Admin\Report\ViewReport;
use App\Livewire\Lecturer\DepartmentViewReport;
use App\Livewire\Lecturer\FacultyViewReport;
use App\Livewire\Lecturer\SubjectScore;
use App\Models\Lecturer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | A report's figures can't be forged (23 Nov 2026).
 |
 | The single-report screens (admin, the lecturer's own, faculty viewer, HOD)
 | kept the scores in public Livewire properties, which the browser can
 | rewrite. Nobody could change the evaluation table that way, but they could
 | change what their own exported PDF said: an official-looking report with
 | made-up scores.
 |
 |  - The figures are #[Locked]: a rewrite from the browser is rejected.
 |  - The export re-reads every figure from the database just before it
 |    queues, so the PDF always shows the real, current numbers.
 */

function rfRespond(array $world, Lecturer $lecturer, int $score): void
{
    $student = qaStudent($world, strtoupper(uniqid('F')));

    foreach (range(1, 12) as $q) {
        DB::table('evaluation')->insert([
            'student_id' => $student->student_id, 'question_id' => $q, 'course_id' => $world['course_id'],
            'lecturer_id' => $lecturer->lecturer_id, 'academic_sessions_id' => $world['session_id'],
            'score' => $score, 'evaluated_at' => now(),
        ]);
    }
}

beforeEach(function () {
    Queue::fake();

    // Results released, so the lecturer can export (hidden: ResultsReleaseTest).
    $this->world   = qaWorld(['results_released_at' => now()]);
    $this->teacher = qaLecturer($this->world, '1454')->load('user');

    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->teacher->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);

    rfRespond($this->world, $this->teacher, 4);

    $this->admin = qaUser('Admin');

    // Appointed HOD of the teacher's department.
    $this->hod = qaLecturer($this->world, '2001')->load('user');
    DB::table('departments')->where('department_id', $this->world['department_id'])
        ->update(['head_lecturer_id' => $this->hod->lecturer_id]);

    // Faculty report viewer in the teacher's faculty.
    $this->dean = qaLecturer($this->world, '3001')->load('user');
    $this->dean->forceFill(['can_view_faculty_reports' => true])->save();
});

/** [who is looking, which screen, its mount parameters] */
function rfScreen(string $who, object $t): array
{
    $report = [
        'lecturer_id'          => $t->teacher->lecturer_id,
        'course_id'            => $t->world['course_id'],
        'academic_sessions_id' => $t->world['session_id'],
    ];

    return match ($who) {
        'admin'      => [$t->admin, ViewReport::class, $report],
        'own'        => [$t->teacher->user, SubjectScore::class, ['course_id' => $report['course_id'], 'academic_sessions_id' => $report['academic_sessions_id']]],
        'faculty'    => [$t->dean->user, FacultyViewReport::class, $report],
        'department' => [$t->hod->user, DepartmentViewReport::class, $report],
    };
}

it('does not let the browser rewrite the figures on a report', function (string $who, string $property) {
    [$user, $component, $params] = rfScreen($who, $this);

    Livewire::actingAs($user)
        ->test($component, $params)
        ->set($property, ['total_students' => 60, 'total_score' => 60]);
})->with(['admin', 'own', 'faculty', 'department'])
  ->with(['overallStats', 'evaluationSummary', 'subjectInfo', 'semesterInfo', 'lecturer_name'])
  ->throws(CannotUpdateLockedPropertyException::class);

it('exports the figures in the database, not the ones loaded with the page', function (string $who) {
    [$user, $component, $params] = rfScreen($who, $this);

    $page = Livewire::actingAs($user)->test($component, $params);

    // A second student submits (score 2) after the page was opened.
    rfRespond($this->world, $this->teacher, 2);

    $page->call('exportToPdf');

    Queue::assertPushed(ExportReportPdf::class, fn (ExportReportPdf $job) => $job->data['overallStats']['total_students'] === 2
        && $job->data['sectionRows'][0]['questions'][0]['avg'] === 3.0);
})->with(['admin', 'own', 'faculty', 'department']);

it('refuses to export once there are no respondents, whatever the page loaded', function (string $who) {
    [$user, $component, $params] = rfScreen($who, $this);

    $page = Livewire::actingAs($user)->test($component, $params);

    // The only submission is withdrawn (e.g. an admin correction) after the page opened.
    DB::table('evaluation')->delete();

    $page->call('exportToPdf')->assertSet('exportId', null);

    Queue::assertNothingPushed();
})->with(['admin', 'own', 'faculty', 'department']);
