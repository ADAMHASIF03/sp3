<?php

use App\Livewire\Admin\Courses\CourseTable;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Programmes and their faculties are eager-loaded (with) and the counts come
 | from withCount, all in CourseTable::datasource(). Each course here is in
 | two programmes; if a column ever read a relation per row instead, a page of
 | 10 would cost 10–30 extra queries and this would fail.
 */

it('renders a page of courses without N+1 queries', function () {
    $faculty = Faculty::create(['faculty_code' => 'FQC', 'faculty_name' => 'Fakulti Query Count']);
    $first   = Programme::create(['programme_code' => 'PQA', 'programme_name' => 'Programme A', 'faculty_id' => $faculty->faculty_id]);
    $second  = Programme::create(['programme_code' => 'PQB', 'programme_name' => 'Programme B', 'faculty_id' => $faculty->faculty_id]);

    foreach (range(1, 10) as $i) {
        $course = Course::create(['course_code' => sprintf('CQ%03d', $i), 'course_name' => "Course Query {$i}", 'credit_hours' => 3]);

        DB::table('course_programme')->insert([
            ['course_id' => $course->course_id, 'programme_id' => $first->programme_id],
            ['course_id' => $course->course_id, 'programme_id' => $second->programme_id],
        ]);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () {
        Livewire::test(CourseTable::class)->assertSee('Course Query 10');
    });
});
