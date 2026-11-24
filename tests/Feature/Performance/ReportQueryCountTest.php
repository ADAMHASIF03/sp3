<?php

use App\Livewire\Admin\Report\ReportList;
use App\Livewire\Admin\Report\ReportTable;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Reports.
 |
 |  - The table selects the score and respondent count as subqueries in the
 |    same statement, so 10 rows cost the same as 1.
 |  - The page's summary cards are ONE aggregate query. The old page loaded
 |    every teaching assignment of every session (with five relations each)
 |    on every render, just to average them.
 */

function rqWorld(): array
{
    $world = qaWorld();

    foreach (range(1, 10) as $i) {
        $user = qaUser('Lecturer');
        $user->forceFill(['name' => sprintf('AAA Report Lecturer %02d', $i)])->save();

        $lecturer = Lecturer::create([
            'staff_number' => (string) (7000 + $i), 'users_id' => $user->id,
            'faculty_id' => $world['faculty_id'], 'department_id' => $world['department_id'],
        ]);

        $courseId = DB::table('courses')->insertGetId(['course_code' => "RQ{$i}000", 'course_name' => "COURSE {$i}", 'credit_hours' => 3]);

        Teaching_Assigment::create([
            'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $courseId,
            'academic_sessions_id' => $world['session_id'],
        ]);
    }

    return $world;
}

it('renders a page of reports without N+1 queries', function () {
    $world = rqWorld();
    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () use ($world) {
        Livewire::test(ReportTable::class, ['sessionId' => $world['session_id']])
            ->assertSee('AAA Report Lecturer 10');
    });
});

it('summarises a session without loading every row', function () {
    rqWorld();
    $this->actingAs(qaUser('Admin'));

    // The page renders the table inside it, so this budget covers both:
    // the table's ~8 queries plus the page's selectors and ONE summary query.
    assertQueriesBelow(20, function () {
        Livewire::test(ReportList::class)->assertOk();
    });
});
