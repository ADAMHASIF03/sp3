<?php

use App\Livewire\Lecturer\DepartmentReportList;
use App\Livewire\Lecturer\DepartmentReportTable;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/** Markup of the lecturer cell — only table rows render it, not the filter dropdown. */
function drtRow(string $name): string
{
    return '<div class="font-medium">' . e($name) . '</div>';
}

/*
 | DepartmentReportTable (PowerGrid) is its own Livewire endpoint. Whatever the
 | browser sends — search, filter values, sort — a KJ must only ever see
 | teaching assignments of their own department, and the Lecturer / Course
 | filter dropdowns must only offer that department's lecturers and courses.
 */

beforeEach(function () {
    // Faculty, department JPA, course PEDAGOGI, active session with results
    // released (hidden sessions: ResultsReleaseTest).
    $this->world = qaWorld(['results_released_at' => now()]);

    $this->otherDeptId = DB::table('departments')->insertGetId([
        'faculty_id' => $this->world['faculty_id'], 'code' => 'JEK', 'name' => 'JABATAN EKONOMI',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    // The appointed HOD of JPA.
    $this->head = qaLecturer($this->world, '1000');
    DB::table('departments')->where('department_id', $this->world['department_id'])
        ->update(['head_lecturer_id' => $this->head->lecturer_id]);

    // A JPA lecturer, teaching PEDAGOGI with one evaluated student.
    $this->peer = qaLecturer($this->world, '1001');
    $student = qaStudent($this->world, '23BE001');
    qaEnrol($student, $this->peer, $this->world);
    DB::table('evaluation')->insert([
        'student_id' => $student->student_id, 'question_id' => 1,
        'course_id' => $this->world['course_id'], 'lecturer_id' => $this->peer->lecturer_id,
        'academic_sessions_id' => $this->world['session_id'], 'score' => 4,
    ]);

    // A second JPA lecturer, no respondents yet.
    $this->quiet = qaLecturer($this->world, '1002');
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->quiet->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);

    // An outsider in JEK, teaching a course nobody in JPA teaches.
    $this->outsider = qaLecturer($this->world, '2001');
    DB::table('lecturers')->where('lecturer_id', $this->outsider->lecturer_id)
        ->update(['department_id' => $this->otherDeptId]);

    $this->outsiderCourseId = DB::table('courses')->insertGetId([
        'course_code' => 'XECO9999', 'course_name' => 'OUTSIDER COURSE', 'credit_hours' => 3,
    ]);
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->outsider->lecturer_id, 'course_id' => $this->outsiderCourseId,
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);
});

it('forbids anyone who is not an appointed HOD', function () {
    // A plain JPA lecturer, an admin and a student.
    foreach ([$this->peer->user, qaUser('Admin'), qaUser('Student')] as $user) {
        Livewire::actingAs($user)
            ->test(DepartmentReportTable::class)
            ->assertForbidden();
    }
});

it('shows the HOD only their own department', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->assertSee($this->peer->user->name)
        ->assertSee($this->quiet->user->name)
        ->assertSee('PEDAGOGI')
        ->assertDontSee($this->outsider->user->name)
        ->assertDontSee('OUTSIDER COURSE');
});

it('only offers this department\'s lecturers and courses in the filters', function () {
    // Filter option labels render in the page; the outsider's name and course
    // must not appear anywhere, including the dropdowns.
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->assertDontSee('XECO9999')
        ->assertDontSee($this->outsider->user->name);
});

it('filters by lecturer', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('filters', ['lecturer_cell' => ['type' => 'select', 'value' => $this->quiet->lecturer_id]])
        ->assertSeeHtml(drtRow($this->quiet->user->name))
        ->assertDontSeeHtml(drtRow($this->peer->user->name));
});

it('does not leak an outsider through the lecturer or course filter', function () {
    // Ids of another department's lecturer and course, sent from the browser,
    // match nothing — the department scope still applies underneath.
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('filters', ['lecturer_cell' => ['type' => 'select', 'value' => $this->outsider->lecturer_id]])
        ->assertDontSee('OUTSIDER COURSE')
        ->set('filters', ['course_cell' => ['type' => 'select', 'value' => $this->outsiderCourseId]])
        ->assertDontSee('OUTSIDER COURSE');
});

it('does not leak an outsider through search', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('search', 'XECO')
        ->assertDontSee('OUTSIDER COURSE');
});

it('ignores junk filter values', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('filters', ['lecturer_cell' => ['type' => 'select', 'value' => '1 OR 1=1']])
        ->assertSeeHtml(drtRow($this->peer->user->name))
        ->assertSeeHtml(drtRow($this->quiet->user->name))
        ->assertDontSee($this->outsider->user->name);
});

it('filters by respondents', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('filters', ['band_badge' => ['type' => 'select', 'value' => 'none']])
        ->assertSeeHtml(drtRow($this->quiet->user->name))
        ->assertDontSeeHtml(drtRow($this->peer->user->name))
        ->set('filters', ['band_badge' => ['type' => 'select', 'value' => 'has']])
        ->assertSeeHtml(drtRow($this->peer->user->name))
        ->assertDontSeeHtml(drtRow($this->quiet->user->name));
});

it('does not let the browser change the session', function () {
    expect(fn () => Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class, ['sessionId' => $this->world['session_id']])
        ->set('sessionId', 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('shows the department average on the page cards', function () {
    // One evaluated course (score 4/5 → 48.00/60) out of two in the department.
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportList::class)
        ->assertViewHas('summary', fn (array $s) => $s['courses_total'] === 2
            && $s['courses_scored'] === 1
            && $s['courses_unscored'] === 1
            && $s['average'] === 48.0);
});

/* ------------------------------------------------ session default + cards */

it('opens on the department\'s active session, not "All sessions"', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportList::class)
        ->assertSet('academicSessionFilter', (string) $this->world['session_id']);
});

it('only lists sessions the department taught in', function () {
    // A session where only the outsider's department (JEK) has teaching.
    $jekOnly = DB::table('academic_sessions')->insertGetId([
        'session_code' => '9991', 'academic_year' => '2024/2025', 'term' => 1,
        'programme_type_id' => $this->world['type_id'], 'status' => 'N', 'evaluation_open' => 'N',
        'results_released_at' => now(), // released, so only the department rule can exclude it
    ]);
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $this->outsider->lecturer_id, 'course_id' => $this->outsiderCourseId,
        'academic_sessions_id' => $jekOnly, 'department_id' => $this->otherDeptId, 'assigned_at' => now(),
    ]);

    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportList::class)
        ->assertViewHas('academicSessions', fn ($sessions) => $sessions->pluck('academic_sessions_id')->contains($this->world['session_id'])
            && ! $sessions->pluck('academic_sessions_id')->contains($jekOnly));
});

it('applies the no-respondent quick filter from the courses card', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->dispatch('department-report-quick-filter', filter: 'no-respondent')
        ->assertSeeHtml(drtRow($this->quiet->user->name))
        ->assertDontSeeHtml(drtRow($this->peer->user->name));
});

it('ignores a quick filter key that is not whitelisted', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->dispatch('department-report-quick-filter', filter: 'lecturer_cell')
        ->assertSeeHtml(drtRow($this->peer->user->name))
        ->assertSeeHtml(drtRow($this->quiet->user->name));
});

/* --------------------------------------------- staff number display (0135) */

it('shows staff numbers padded to 4 digits and finds them by the padded form', function () {
    // Stored unpadded (StaffNumber::normalize rule); printed as 0087.
    $short = qaLecturer($this->world, '87');
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $short->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(),
    ]);

    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->assertSee('0087')
        ->set('search', '0087')
        ->assertSeeHtml(drtRow($short->user->name))
        ->assertDontSeeHtml(drtRow($this->peer->user->name));
});

it('still finds rows by course name after code and name share one column', function () {
    Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->set('search', 'PEDAGO')
        ->assertSeeHtml(drtRow($this->peer->user->name))
        ->assertDontSee('OUTSIDER COURSE');
});

it('does not show a Respondents column or expandable rows', function () {
    // The KJ sees respondents inside each report, not in the list.
    //
    // Asserted through visibleColumns rather than by grepping the HTML for
    // data-column="respondent_count". PowerGrid v7 builds the header from the
    // full column list (table/header.blade.php: $columns = $__partial->columns)
    // while rows iterate visibleColumns, which filters forceHidden. So every
    // export-only column leaves a <th style="display:none"> carrying its label,
    // and respondent_count is one of six here. No cell is rendered and no value
    // reaches the page; it is the row that has to stay clean, and visibleColumns
    // is exactly what decides that.
    $table = Livewire::actingAs($this->head->user)
        ->test(DepartmentReportTable::class)
        ->assertDontSeeHtml('responsive-row-expand-container');

    $rendered = collect($table->instance()->visibleColumns)
        ->map(fn ($column) => data_get($column, 'field'));

    expect($rendered)->not->toContain('respondent_count');
});
