<?php

use App\Models\Department;
use App\Models\User;

it('blocks a lecturer from another department report', function () {
    $ownDepartment   = Department::factory()->create();
    $otherDepartment = Department::factory()->create();

    $outsider = User::factory()->lecturer()->create([
        'department_id' => $ownDepartment->id,
    ]);

    $this->actingAs($outsider)
        ->get("/reports/department/{$otherDepartment->id}")
        ->assertForbidden();
});

it('allows the head of department to view their own report', function () {
    $department = Department::factory()->withHead()->create();

    $this->actingAs($department->headLecturer)
        ->get("/reports/department/{$department->id}")
        ->assertOk();
});

it('blocks a student entirely', function () {
    $department = Department::factory()->create();

    $this->actingAs(User::factory()->student()->create())
        ->get("/reports/department/{$department->id}")
        ->assertForbidden();
});

it('redirects a guest to login', function () {
    $department = Department::factory()->create();

    $this->get("/reports/department/{$department->id}")
        ->assertRedirect('/login');
});
