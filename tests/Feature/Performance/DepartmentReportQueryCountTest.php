<?php

use App\Models\Department;
use App\Models\Enrollment;
use App\Models\User;

it('does not N+1 on the department report', function () {
    $department = Department::factory()->create();

    // KJ is a relationship, not a role column
    $head = User::factory()->lecturer()->create(['department_id' => $department->id]);
    $department->update(['head_lecturer_id' => $head->id]);

    Enrollment::factory()
        ->count(200)
        ->for($department)
        ->create();

    assertQueriesBelow(25, function () use ($head, $department) {
        $this->actingAs($head)
            ->get("/reports/department/{$department->id}")
            ->assertOk();
    });
});
