<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});


it('blocks a faculty user from another faculty\'s report', function () {
    $intruder = User::factory()->create(['faculty_id' => 2]);
    $report   = Report::factory()->create(['faculty_id' => 1]);

    $this->actingAs($intruder)
        ->get(route('faculty.reports.show', $report))
        ->assertForbidden();
});

it('allows a faculty user to view their own faculty\'s report', function () {
    // same setup, matching faculty_id, ->assertOk()
});
