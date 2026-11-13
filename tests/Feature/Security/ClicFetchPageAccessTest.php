<?php

use App\Jobs\ApplyClicEnrolment;
use App\Jobs\ApplyClicReference;
use App\Jobs\PreviewClicFetch;
use App\Livewire\Admin\Clic\ClicFetch;
use App\Models\ClicFetchRun;
use App\Models\User;
use App\Support\Clic\SectionReport;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| Admin → Fetch from CLiC. Runs in CI: CLiC is switched off here (no host),
| so nothing in this file talks to the real CLiC database.
*/

/** A report section in the real shape, with only the "new" count set. */
function fakeSection(string $label, int $new): array
{
    return ['new' => $new] + (new SectionReport($label))->toArray();
}

beforeEach(function () {
    config(['database.connections.clic.host' => null]);
});

it('lets an admin open the CLiC fetch page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.import.clic'))
        ->assertOk()
        ->assertSee('Fetch from CLiC')
        ->assertSee('not set up');
});

it('sends a student away from the CLiC fetch page', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('admin.import.clic'))
        ->assertRedirect(route('home'));
});

it('sends a guest to the login page', function () {
    $this->get(route('admin.import.clic'))
        ->assertRedirect(route('login'));
});

it('refuses a session code CLiC did not offer and queues nothing', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(ClicFetch::class)
        ->set('sessionCode', '262')
        ->call('preview')
        ->assertHasErrors('sessionCode');

    Queue::assertNotPushed(PreviewClicFetch::class);
    expect(ClicFetchRun::count())->toBe(0);
});

it('forbids a student from applying reference data', function () {
    Queue::fake();
    $student = User::factory()->student()->create();

    Livewire::actingAs($student)
        ->test(ClicFetch::class)
        ->call('applyReference')
        ->assertForbidden();

    Queue::assertNothingPushed();
});

it('does not queue an apply for a run that was never previewed', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    ClicFetchRun::create([
        'session_code' => '262',
        'status'       => ClicFetchRun::STATUS_FAILED,
        'users_id'     => $admin->id,
    ]);

    Livewire::actingAs($admin)
        ->test(ClicFetch::class)
        ->call('applyReference');

    Queue::assertNotPushed(ApplyClicReference::class);
    expect(ClicFetchRun::first()->reference_status)->toBeNull();
});

it('forbids a student from applying students and enrolment', function () {
    Queue::fake();
    $student = User::factory()->student()->create();

    Livewire::actingAs($student)
        ->test(ClicFetch::class)
        ->call('applyEnrolment')
        ->assertForbidden();

    Queue::assertNothingPushed();
});

it('does not apply students and enrolment before reference data is in SP3', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    ClicFetchRun::create([
        'session_code' => '262',
        'status'       => ClicFetchRun::STATUS_PREVIEWED,
        'users_id'     => $admin->id,
        // Reference data still has changes and was never applied.
        'report'       => ['sections' => [
            'course'    => fakeSection('Course', new: 3),
            'student'   => fakeSection('Student', new: 10),
            'enrolment' => fakeSection('Enrolment', new: 40),
        ]],
    ]);

    Livewire::actingAs($admin)
        ->test(ClicFetch::class)
        ->call('applyEnrolment');

    Queue::assertNotPushed(ApplyClicEnrolment::class);
    expect(ClicFetchRun::first()->enrolment_status)->toBeNull();
});

it('does not let the browser choose which run is shown', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => Livewire::actingAs($admin)
        ->test(ClicFetch::class)
        ->set('runId', 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

/* ------------------------------------------------- safety limits (12 Nov) */

/** A previewed run ready for "Apply students & enrolment", with or without warnings. */
function readyRun(User $admin, array $breaches = [], bool $withApprovalList = true): ClicFetchRun
{
    $report = ['sections' => ['enrolment' => fakeSection('Enrolment', new: 40)]];

    if ($withApprovalList) {
        $report['guard'] = [
            'measures' => [],
            'breaches' => $breaches,
            'approved' => ['enrol_remove' => [], 'deactivate' => []],
        ];
    }

    return ClicFetchRun::create([
        'session_code' => '262',
        'status'       => ClicFetchRun::STATUS_PREVIEWED,
        'users_id'     => $admin->id,
        'report'       => $report,
    ]);
}

it('queues the apply with no confirmation when no limit was crossed', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    readyRun($admin);

    Livewire::actingAs($admin)->test(ClicFetch::class)->call('applyEnrolment');

    Queue::assertPushed(ApplyClicEnrolment::class);
    expect(ClicFetchRun::first()->enrolment_confirmed_at)->toBeNull();
});

it('does not apply past a safety limit until the admin confirms', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    readyRun($admin, ['removals' => '2,000 enrolments would be removed.']);

    Livewire::actingAs($admin)->test(ClicFetch::class)->call('applyEnrolment');

    Queue::assertNotPushed(ApplyClicEnrolment::class);
    expect(ClicFetchRun::first()->enrolment_status)->toBeNull();
});

it('records who confirmed an apply past a safety limit', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    readyRun($admin, ['removals' => '2,000 enrolments would be removed.']);

    Livewire::actingAs($admin)->test(ClicFetch::class)
        ->assertSee('Check these numbers before applying')
        ->set('confirmLimits', true)
        ->call('applyEnrolment');

    Queue::assertPushed(ApplyClicEnrolment::class);
    $run = ClicFetchRun::first();
    expect($run->enrolment_confirmed_by)->toBe($admin->id)
        ->and($run->enrolment_confirmed_at)->not->toBeNull();
});

it('does not apply a preview made before the safety limits existed', function () {
    Queue::fake();
    $admin = User::factory()->admin()->create();
    readyRun($admin, withApprovalList: false);

    Livewire::actingAs($admin)->test(ClicFetch::class)
        ->assertSee('Run Preview again')
        ->call('applyEnrolment');

    Queue::assertNotPushed(ApplyClicEnrolment::class);
});
