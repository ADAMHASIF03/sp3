<?php

use App\Livewire\Admin\Student\StudentTable;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | Admin → Students is a PowerGrid table (StudentTable) since 23 Nov 2026,
 | built the same way as Admin → Lecturers.
 |
 |  - Only student accounts are listed.
 |  - The name links to the student's page.
 |  - Tabs: no subjects this session, no email, never signed in. The old
 |    ?account=no_email | not_activated links open the matching tab.
 |  - Faculty / programme filters are client-writable: non-integers ignored.
 |  - Row actions only dispatch an event; StudentList (the page) confirms and
 |    acts (see StudentListPageTest).
 */

function stStudent(array $world, array $student = [], ?string $email = null, ?string $password = 'Password123'): Student
{
    $user = qaUser('Student', $email, $password);

    return Student::create($student + [
        'matric_number' => strtoupper(uniqid('M')), 'users_id' => $user->id, 'programme_id' => $world['programme_id'],
    ])->load('user');
}

function stProgramme(array $world, string $code, int $facultyId): int
{
    return DB::table('programmes')->insertGetId([
        'programme_code' => $code, 'programme_name' => "PROGRAMME {$code}", 'level' => 'Degree',
        'faculty_id' => $facultyId, 'programme_type_id' => $world['type_id'],
    ]);
}

function stEnrol(array $world, Student $student): void
{
    DB::table('subject_enrollment')->insert([
        'student_id' => $student->student_id, 'course_id' => $world['course_id'],
        'academic_sessions_id' => $world['session_id'],
    ]);
}

beforeEach(function () {
    $this->world = qaWorld();
    $this->admin = qaUser('Admin');
});

/* ------------------------------------------------------------ access */

it('forbids non-admins from loading the student table', function (string $role) {
    Livewire::actingAs(qaUser($role))
        ->test(StudentTable::class)
        ->assertForbidden();
})->with(['Lecturer', 'Student']);

/* ------------------------------------------------------------ listing */

it('lists students with a link to their page, programme and faculty', function () {
    $s = stStudent($this->world, ['matric_number' => '23BE777']);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->assertSee($s->user->name)
        ->assertSee('23BE777')
        ->assertSee('BE02')
        ->assertSee('FACULTY OF EDUCATION')
        ->assertSeeHtml(route('admin.student.show', $s->student_id));
});

it('lists student accounts only', function () {
    $student = stStudent($this->world);

    // A student row whose account is not a student (data from an import gone wrong).
    $admin = qaUser('Admin');
    $odd = Student::create(['matric_number' => 'ODD001', 'users_id' => $admin->id, 'programme_id' => $this->world['programme_id']]);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->assertSee($student->user->name)
        ->assertDontSee('ODD001');
});

it('flags students with no email or who never signed in', function () {
    stStudent($this->world, email: '');
    stStudent($this->world, password: '');

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->assertSee('No email')
        ->assertSee('Never signed in');
});

it('shows names with & once, not as &amp;', function () {
    $facultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'FMK', 'faculty_name' => 'FAKULTI MULTIMEDIA KREATIF & KOMPUTERAN']);
    stStudent($this->world, ['programme_id' => stProgramme($this->world, 'MK01', $facultyId)]);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->assertSee('FAKULTI MULTIMEDIA KREATIF & KOMPUTERAN')
        ->assertDontSeeHtml('&amp;amp;');
});

/* ------------------------------------------------------------ search */

it('finds a student by name, email or matric number', function () {
    $a = stStudent($this->world, ['matric_number' => '23BE101'], email: 'nur.aisyah@student.uis.edu.my');
    $b = stStudent($this->world, ['matric_number' => '23BE202']);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->set('search', '23BE101')
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name)
        ->set('search', 'nur.aisyah')
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name)
        ->set('search', $b->user->name)
        ->assertSee($b->user->name)
        ->assertDontSee($a->user->name);
});

/* ------------------------------------------------------------ tabs and links */

it('lists only students with no email on that tab, from the old link', function () {
    // Regression: the old filter was whereHas(user, email IS NULL OR email = '')
    // without brackets, so the OR escaped the user match and listed everyone
    // as soon as ONE account had an empty email.
    $noEmail   = stStudent($this->world, email: '');
    $withEmail = stStudent($this->world);

    Livewire::actingAs($this->admin)
        ->withQueryParams(['account' => 'no_email'])
        ->test(StudentTable::class)
        ->assertSet('activeTab', 'no_email')
        ->assertSee($noEmail->user->name)
        ->assertDontSee($withEmail->user->name);
});

it('lists only students who never signed in on that tab', function () {
    $never  = stStudent($this->world, password: '');
    $active = stStudent($this->world);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->call('selectTab', 'not_activated')
        ->assertSee($never->user->name)
        ->assertDontSee($active->user->name);
});

it('lists only students with no subjects this session on that tab', function () {
    $enrolled = stStudent($this->world);
    $none     = stStudent($this->world);
    stEnrol($this->world, $enrolled);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->call('selectTab', 'no_subjects')
        ->assertSee($none->user->name)
        ->assertDontSee($enrolled->user->name);
});

it('ignores link values it does not offer', function (string $value) {
    $s = stStudent($this->world);

    Livewire::actingAs($this->admin)
        ->withQueryParams(['account' => $value])
        ->test(StudentTable::class)
        ->assertSet('activeTab', 'all')
        ->assertSee($s->user->name);
})->with(['everyone', "no_email' OR '1'='1"]);

/* ------------------------------------------------------------ filters */

it('filters students by faculty and programme', function () {
    $otherFaculty = DB::table('faculty')->insertGetId(['faculty_code' => 'FSK', 'faculty_name' => 'FAKULTI SAINS KOMPUTER']);
    $otherProg    = stProgramme($this->world, 'CS01', $otherFaculty);

    $a = stStudent($this->world);
    $b = stStudent($this->world, ['programme_id' => $otherProg]);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->set('filters', ['faculty_id' => ['type' => 'select', 'value' => $otherFaculty]])
        ->assertSee($b->user->name)
        ->assertDontSee($a->user->name);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->set('filters', ['programme_id' => ['type' => 'select', 'value' => $this->world['programme_id']]])
        ->assertSee($a->user->name)
        ->assertDontSee($b->user->name);
});

it('ignores filter values that are not integers', function (string $filter) {
    $a = stStudent($this->world);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->set('filters', [$filter => ['type' => 'select', 'value' => '1 OR 1=1']])
        ->assertOk()
        ->assertSee($a->user->name);
})->with(['faculty_id', 'programme_id']);

/* ------------------------------------------------------------ row actions */

it('sends row actions to the page instead of acting itself', function () {
    stStudent($this->world);

    Livewire::actingAs($this->admin)
        ->test(StudentTable::class)
        ->assertSeeHtml('student-confirm-reset-password');
});
