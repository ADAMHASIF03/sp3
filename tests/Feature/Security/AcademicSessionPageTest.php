<?php

use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Models\AcademicSession;
use App\Models\ProgrammeType;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Academic sessions (20 Nov 2026):
 |  - A small list (a few sessions per year), so it is a Flux table on the page
 |    itself, not PowerGrid. Each row has an Actions menu; activating / opening /
 |    closing still runs through AcademicSessionList::toggleStatus() /
 |    toggleEvaluation(), which keep their own tests in
 |    AdminDepartmentManagementTest.
 |  - Two filters: programme type and status. Both are client-writable, so
 |    anything not offered in the dropdown is ignored.
 |  - New: the admin sets a session's start and end date (upstream has none).
 |
 | Every public method and property is client-reachable (CLAUDE.md): the
 | session being edited is #[Locked], and the dates are validated.
 */

beforeEach(function () {
    $this->admin   = qaUser('Admin');
    $this->diploma = ProgrammeType::create(['name' => 'DIPLOMA']);
    $this->asasi   = ProgrammeType::create(['name' => 'ASASI']);

    $this->current = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 2, 'session_code' => '262',
        'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $this->diploma->id,
    ]);

    $this->older = AcademicSession::create([
        'academic_year' => '2025/2026', 'term' => 2, 'session_code' => '252',
        'status' => 'N', 'evaluation_open' => 'N', 'programme_type_id' => $this->asasi->id,
    ]);
});

/* ------------------------------------------------------------ set dates */

it('lets an admin set a session\'s start and end date', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('editDates', $this->current->academic_sessions_id)
        ->set('startDate', '2026-11-01')
        ->set('endDate', '2027-03-15')
        ->call('saveDates')
        ->assertHasNoErrors();

    $fresh = $this->current->fresh();

    expect(substr((string) $fresh->start_date, 0, 10))->toBe('2026-11-01')
        ->and(substr((string) $fresh->end_date, 0, 10))->toBe('2027-03-15');
});

it('rejects dates that are missing, malformed or in the wrong order', function (string $start, string $end, string $field) {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('editDates', $this->current->academic_sessions_id)
        ->set('startDate', $start)
        ->set('endDate', $end)
        ->call('saveDates')
        ->assertHasErrors($field);

    expect($this->current->fresh()->start_date)->toBeNull();
})->with([
    'missing start'         => ['', '2027-03-15', 'startDate'],
    'missing end'           => ['2026-11-01', '', 'endDate'],
    'not a date'            => ['soon', '2027-03-15', 'startDate'],
    'end before start'      => ['2027-03-15', '2026-11-01', 'endDate'],
]);

it('changes only the dates, never status or evaluation, when saving dates', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('editDates', $this->older->academic_sessions_id)
        ->set('startDate', '2025-11-01')
        ->set('endDate', '2026-03-15')
        ->call('saveDates');

    expect($this->older->fresh()->status)->toBe('N')
        ->and($this->older->fresh()->evaluation_open)->toBe('N');
});

it('does not let the browser pick which session gets the dates', function () {
    // selectedId is #[Locked]: only editDates() (admin-checked) sets it.
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('editDates', $this->current->academic_sessions_id)
        ->set('selectedId', $this->older->academic_sessions_id);
})->throws(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

it('forbids a non-admin from setting dates', function () {
    Livewire::actingAs(qaUser('Lecturer'))
        ->test(AcademicSessionList::class)
        ->call('editDates', $this->current->academic_sessions_id)
        ->assertForbidden();
});

it('refuses to save dates when no session was chosen', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->set('startDate', '2026-11-01')
        ->set('endDate', '2027-03-15')
        ->call('saveDates')
        ->assertNotFound();
});

/* ------------------------------------------------------------ evaluation shortcuts */

it('opens evaluation only for the current session and never closes it by accident', function () {
    $page = Livewire::actingAs($this->admin)->test(AcademicSessionList::class);

    $page->call('openEvaluation', $this->current->academic_sessions_id);
    expect($this->current->fresh()->evaluation_open)->toBe('Y');

    // A second "open" (e.g. a stale button) must not flip it back to closed.
    $page->call('openEvaluation', $this->current->academic_sessions_id);
    expect($this->current->fresh()->evaluation_open)->toBe('Y');
});

it('closes evaluation only when it is open', function () {
    $this->current->update(['evaluation_open' => 'Y']);

    $page = Livewire::actingAs($this->admin)->test(AcademicSessionList::class)
        ->call('confirmCloseEvaluation', $this->current->academic_sessions_id)
        ->call('closeSelectedEvaluation');

    expect($this->current->fresh()->evaluation_open)->toBe('N');

    // Again on an already-closed session: stays closed (does not re-open).
    $page->call('confirmCloseEvaluation', $this->current->academic_sessions_id)
        ->call('closeSelectedEvaluation');

    expect($this->current->fresh()->evaluation_open)->toBe('N');
});

it('activates the chosen session through the confirmation step', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->call('confirmActivate', $this->older->academic_sessions_id)
        ->call('activateSelected');

    expect($this->older->fresh()->status)->toBe('Y');
});

/* ------------------------------------------------------------ table */

it('lists sessions with programme type, dates and status for an admin', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->assertSee('2026/2027')
        ->assertSee('2025/2026')
        ->assertSee('DIPLOMA')
        ->assertSee('ASASI')
        ->assertSee('Not set');   // no dates yet
});

it('shows the dates once they are set', function () {
    $this->current->update(['start_date' => '2026-11-01', 'end_date' => '2027-03-15']);

    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->assertSee('1 Nov 2026')
        ->assertSee('15 Mar 2027');
});

it('offers only the actions that make sense for each session', function () {
    // current: active, evaluation closed. older: inactive.
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->assertSee('Activate session')     // older
        ->assertSee('Open evaluation')      // current
        ->assertDontSee('Close evaluation'); // nothing is open (and no modal is open)
});

it('shows no sessions to a non-admin', function (string $role) {
    // The route is admin-only; this is the component's own guard.
    Livewire::actingAs(qaUser($role))
        ->test(AcademicSessionList::class)
        ->assertDontSee('2026/2027')
        ->assertDontSee('2025/2026');
})->with(['Lecturer', 'Student']);

it('filters sessions by programme type', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->set('typeFilter', (string) $this->asasi->id)
        ->assertSee('2025/2026')
        ->assertDontSee('2026/2027');
});

it('filters sessions by status', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->set('statusFilter', 'active')
        ->assertSee('2026/2027')
        ->assertDontSee('2025/2026')
        ->set('statusFilter', 'inactive')
        ->assertSee('2025/2026')
        ->assertDontSee('2026/2027');
});

it('combines the two filters', function () {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->set('typeFilter', (string) $this->asasi->id)
        ->set('statusFilter', 'active')
        ->assertDontSee('2026/2027')
        ->assertDontSee('2025/2026')
        ->assertSee('No sessions match');
});

it('ignores filter values it does not offer', function (string $filter, string $value) {
    Livewire::actingAs($this->admin)
        ->test(AcademicSessionList::class)
        ->set($filter, $value)
        ->assertOk()
        ->assertSee('2026/2027')
        ->assertSee('2025/2026');
})->with([
    'type, not an integer'      => ['typeFilter', '1 OR 1=1'],
    'type, no such type'        => ['typeFilter', '999999'],
    'status, not offered'       => ['statusFilter', "Y' OR '1'='1"],
    'status, raw column value'  => ['statusFilter', 'Y'],
]);
