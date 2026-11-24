<?php

use App\Livewire\Admin\Lecturer\LecturerShow;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | One lecturer's page: profile, per-course progress and a page of 20 students.
 | Everything is aggregated or joined in SQL, so 20 students cost the same
 | handful of queries as 1.
 */

it('renders a lecturer page without N+1 queries', function () {
    $world    = qaWorld();
    $lecturer = qaLecturer($world);

    DB::table('departments')->where('department_id', $world['department_id'])
        ->update(['head_lecturer_id' => $lecturer->lecturer_id]);

    foreach (range(1, 20) as $i) {
        qaEnrol(qaStudent($world, sprintf('23QC%03d', $i)), $lecturer, $world);
    }

    $this->actingAs(qaUser('Admin'));

    assertQueriesBelow(15, function () use ($lecturer) {
        Livewire::test(LecturerShow::class, ['lecturer' => $lecturer])->assertSee('23QC020');
    });
});
