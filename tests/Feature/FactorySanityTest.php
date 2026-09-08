<?php

use App\Models\Department;

it('builds a department with a head', function () {
    $department = Department::factory()->withHead()->create();

    expect($department->head_lecturer_id)->not->toBeNull()
        ->and($department->headLecturer->role)->toBe('lecturer')
        ->and($department->faculty)->not->toBeNull();
});
