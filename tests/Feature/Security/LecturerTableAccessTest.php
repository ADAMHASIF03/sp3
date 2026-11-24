<?php

use App\Livewire\Admin\Lecturer\LecturerTable;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\ProgrammeType;
use App\Models\Teaching_Assigment;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Lecturers is a PowerGrid table (LecturerTable) since 20 Nov 2026.
 |
 |  - The name links to the lecturer's page.
 |  - Tabs replace the old "tagging" / "account" dropdowns. The dashboard and
 |    the academic session warning still link with ?tagging=untagged_teaching,
 |    so those URL values open the matching tab; anything else is ignored.
 |  - Faculty / department filters are client-writable: non-integers ignored.
 |  - Row actions only dispatch an event; LecturerList (the page) confirms and
 |    acts, with its own admin checks (see LecturerListPageTest).
 */

function ltLecturer(array $lecturer = [], ?string $email = null, ?string $password = 'Password123'): Lecturer
{
    $user = qaUser('Lecturer', $email, $password);

    return Lecturer::create($lecturer + ['staff_number' => uniqid('S'), 'users_id' => $user->id])->load('user');
}

beforeEach(function () {
    $this->admin = qaUser('Admin');

    $this->fepp = Faculty::create(['faculty_code' => 'FEPP', 'faculty_name' => 'Fakulti Ekonomi']);
    $this->fsk  = Faculty::create(['faculty_code' => 'FSK',  'faculty_name' => 'Fakulti Sains Komputer']);
    $this->jpa  = Department::create(['faculty_id' => $this->fepp->faculty_id, 'code' => 'JPA', 'name' => 'Jabatan Perakaunan']);
    $this->jsk  = Department::create(['faculty_id' => $this->fsk->faculty_id,  'code' => 'JSK', 'name' => 'Jabatan Sains Komputer']);

    $type = ProgrammeType::create(['name' => 'DIPLOMA']);
    $this->session = AcademicSession::create([
        'academic_year' => '2026/2027', 'term' => 1, 'session_code' => 'LT1',
        'status' => 'Y', 'evaluation_open' => 'N', 'programme_type_id' => $type->id,
    ]);
});

/* ------------------------------------------------------------ access */

it('forbids non-admins from loading the lecturer table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(LecturerTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

/* ------------------------------------------------------------ listing */

it('lists lecturers with a link to their page, faculty and department', function () {
    $l = ltLecturer(['staff_number' => '132', 'faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->assertSee($l->user->name)
        ->assertSee('132')
        ->assertSee('Fakulti Ekonomi')
        ->assertSee('Jabatan Perakaunan')
        ->assertSeeHtml(route('admin.lecturer.show', $l->lecturer_id));
});

it('shows names with & once, not as &amp;', function () {
    // Regression: the faculty cell escaped the name itself and PowerGrid
    // escaped it again, so "&" showed on screen as "&amp;".
    $fmk = Faculty::create(['faculty_code' => 'FMK', 'faculty_name' => 'FAKULTI MULTIMEDIA KREATIF & KOMPUTERAN']);
    ltLecturer(['faculty_id' => $fmk->faculty_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->assertSee('FAKULTI MULTIMEDIA KREATIF & KOMPUTERAN')
        ->assertDontSeeHtml('&amp;amp;');
});

it('flags lecturers with no email, no department or no faculty', function () {
    ltLecturer([], email: '');
    ltLecturer(['faculty_id' => $this->fepp->faculty_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->assertSee('No email')
        ->assertSee('No department')
        ->assertSee('No faculty');
});

it('shows who has report access', function () {
    $hod = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);
    $this->jpa->forceFill(['head_lecturer_id' => $hod->lecturer_id])->save();

    $dean = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'can_view_faculty_reports' => true]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->assertSee('HOD')
        ->assertSee('Faculty reports');
});

/* ------------------------------------------------------------ search */

it('finds a lecturer by staff number typed with leading zeros', function () {
    $a = ltLecturer(['staff_number' => '132']);
    $b = ltLecturer(['staff_number' => '987']);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->set('search', '0132')
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name);
});

it('finds a lecturer by name or email', function () {
    $a = ltLecturer([], email: 'siti.aminah@uis.edu.my');
    $b = ltLecturer();

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->set('search', 'siti.aminah')
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name)
        ->set('search', $b->user->name)
        ->assertSee($b->user->name)
        ->assertDontSee($a->user->name);
});

/* ------------------------------------------------------------ tabs and links */

it('opens the untagged-and-teaching tab from the dashboard link', function () {
    $untaggedTeaching = ltLecturer(['faculty_id' => $this->fepp->faculty_id]);
    $untaggedIdle     = ltLecturer(['faculty_id' => $this->fepp->faculty_id]);
    $tagged           = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);

    foreach ([$untaggedTeaching, $tagged] as $l) {
        Teaching_Assigment::create(['lecturer_id' => $l->lecturer_id, 'academic_sessions_id' => $this->session->academic_sessions_id]);
    }

    Livewire::actingAs($this->admin)
        ->withQueryParams(['tagging' => 'untagged_teaching'])
        ->test(LecturerTable::class)
        ->assertSet('activeTab', 'untagged_teaching')
        ->assertSee($untaggedTeaching->user->name)
        ->assertDontSee($untaggedIdle->user->name)
        ->assertDontSee($tagged->user->name);
});

it('lists only lecturers with no email on that tab', function () {
    // Regression: the old filter was whereHas(user, email IS NULL OR email = '')
    // without brackets, so the OR escaped the user match and listed everyone
    // as soon as ONE account had an empty email.
    $noEmail   = ltLecturer([], email: '');
    $withEmail = ltLecturer();

    Livewire::actingAs($this->admin)
        ->withQueryParams(['account' => 'no_email'])
        ->test(LecturerTable::class)
        ->assertSet('activeTab', 'no_email')
        ->assertSee($noEmail->user->name)
        ->assertDontSee($withEmail->user->name);
});

it('lists only lecturers who never signed in on that tab', function () {
    $never  = ltLecturer([], password: '');
    $active = ltLecturer();

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->call('selectTab', 'not_activated')
        ->assertSee($never->user->name)
        ->assertDontSee($active->user->name);
});

it('lists only lecturers with no faculty on that tab', function () {
    $orphan = ltLecturer();
    $placed = ltLecturer(['faculty_id' => $this->fepp->faculty_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->call('selectTab', 'no_faculty')
        ->assertSee($orphan->user->name)
        ->assertDontSee($placed->user->name);
});

it('lists only HODs on that tab', function () {
    $hod   = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);
    $other = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);
    $dean  = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'can_view_faculty_reports' => true]);
    $this->jpa->forceFill(['head_lecturer_id' => $hod->lecturer_id])->save();

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->call('selectTab', 'hod')
        ->assertSet('activeTab', 'hod')
        ->assertSee($hod->user->name)
        ->assertDontSee($other->user->name)
        ->assertDontSee($dean->user->name);   // faculty access is not HOD
});

it('ignores link values it does not offer', function (string $param, string $value) {
    $l = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs($this->admin)
        ->withQueryParams([$param => $value])
        ->test(LecturerTable::class)
        ->assertSet('activeTab', 'all')
        ->assertSee($l->user->name);
})->with([
    'tagging, unknown'   => ['tagging', 'everyone'],
    'tagging, injection' => ['tagging', "untagged' OR '1'='1"],
    'account, unknown'   => ['account', 'admins'],
]);

/* ------------------------------------------------------------ filters */

it('filters lecturers by faculty and department', function () {
    $a = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);
    $b = ltLecturer(['faculty_id' => $this->fsk->faculty_id, 'department_id' => $this->jsk->department_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->set('filters', ['faculty_id' => ['type' => 'select', 'value' => $this->fsk->faculty_id]])
        ->assertSee($b->user->name)
        ->assertDontSee($a->user->name);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->set('filters', ['department_id' => ['type' => 'select', 'value' => $this->jpa->department_id]])
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name);
});

it('ignores filter values that are not integers', function (string $filter) {
    $a = ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->set('filters', [$filter => ['type' => 'select', 'value' => '1 OR 1=1']])
        ->assertOk()
        ->assertSee($a->user->name);
})->with(['faculty_id', 'department_id']);

/* ------------------------------------------------------------ row actions */

it('sends row actions to the page instead of acting itself', function () {
    ltLecturer(['faculty_id' => $this->fepp->faculty_id, 'department_id' => $this->jpa->department_id]);

    Livewire::actingAs($this->admin)
        ->test(LecturerTable::class)
        ->assertSeeHtml('lecturer-set-department')
        ->assertSeeHtml('lecturer-department-reports')
        ->assertSeeHtml('lecturer-faculty-reports')
        ->assertSeeHtml('lecturer-confirm-reset-password');
});
