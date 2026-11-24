<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\Lecturer;
use App\Models\User;
use App\Support\LecturerSelection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Admin → Import → e-Campus lecturers.
|
| Makes lecturers who teach e-Campus students available in a session: the
| "my lecturer isn't listed" search (session_lecturers) and, with a
| course_code, the course's suggestions (teaching_assignments).
|
| It only ever adds. A lecturer the CLiC fetch already manages keeps their
| name, and their email unless SP3 has none.
*/

const ECAMPUS_LECTURER_HEADER = "staff_no,full_name,email,faculty_code,course_code\n";

function ecampusLecturerPage(string $body, string $session = '1271', string $header = ECAMPUS_LECTURER_HEADER)
{
    return Livewire::actingAs(test()->admin)
        ->test(ImportCsv::class)
        ->set('ecampusSession', $session)
        ->set('lecturerFile', UploadedFile::fake()->createWithContent('ecampus-lecturers.csv', $header.$body));
}

function teachesIn(string $staff, string $session = '1271'): bool
{
    return DB::table('session_lecturers as sl')
        ->join('lecturers as l', 'l.lecturer_id', '=', 'sl.lecturer_id')
        ->where('sl.session_code', $session)
        ->where('l.staff_number', $staff)
        ->exists();
}

beforeEach(function () {
    Storage::fake('local');

    $this->admin = qaUser('Admin');
    $this->world = qaWorld(['student_selection' => true]);
});

it('creates a new lecturer with no password and makes them searchable in the session', function () {
    ecampusLecturerPage("2087,AMINAH BINTI YUSOF,aminah@uis.edu.my,S7,\n")
        ->assertSet('lecturerShowPreview', true)
        ->call('importLecturers');

    $lecturer = Lecturer::where('staff_number', '2087')->firstOrFail();
    $user     = User::findOrFail($lecturer->users_id);

    expect($user->role)->toBe('Lecturer')
        ->and($user->password)->toBeNull()
        ->and($user->email)->toBe('aminah@uis.edu.my')
        ->and($lecturer->faculty_id)->toBe($this->world['faculty_id'])
        ->and(teachesIn('2087'))->toBeTrue()
        ->and(LecturerSelection::search('1271', 'aminah')->pluck('lecturer_id')->all())->toBe([$lecturer->lecturer_id]);
});

it('previewing writes nothing', function () {
    ecampusLecturerPage("2087,AMINAH,aminah@uis.edu.my,S7,\n")->assertSet('lecturerShowPreview', true);

    expect(Lecturer::count())->toBe(0)
        ->and(DB::table('session_lecturers')->count())->toBe(0);
});

it('keeps an existing lecturer\'s name and email, and adds them to the session', function () {
    $lecturer = qaLecturer($this->world, '1454');
    $before   = $lecturer->user->only(['name', 'email']);

    ecampusLecturerPage("1454,SOMEONE ELSE,other@uis.edu.my,S7,\n")->call('importLecturers');

    expect($lecturer->user->fresh()->only(['name', 'email']))->toBe($before)
        ->and(teachesIn('1454'))->toBeTrue();
});

it('fills in the email of an existing lecturer who has none', function () {
    $lecturer = qaLecturer($this->world, '1454');
    $lecturer->user->forceFill(['email' => null])->save();

    ecampusLecturerPage("1454,X,kamarul@uis.edu.my,,\n")->call('importLecturers');

    expect($lecturer->user->fresh()->email)->toBe('kamarul@uis.edu.my');
});

it('sets the faculty only for a lecturer who has none and no department', function () {
    DB::table('faculty')->insert(['faculty_code' => 'S2', 'faculty_name' => 'FACULTY OF SYARIAH']);

    $tagged   = qaLecturer($this->world, '1454');            // faculty S7 + department
    $untagged = qaLecturer($this->world, '1500', tagged: false);

    ecampusLecturerPage("1454,A,,S2,\n1500,B,,S2,\n")->call('importLecturers');

    $s2 = (int) DB::table('faculty')->where('faculty_code', 'S2')->value('faculty_id');

    expect($tagged->fresh()->faculty_id)->toBe($this->world['faculty_id'])
        ->and($untagged->fresh()->faculty_id)->toBe($s2);
});

it('adds a course suggestion under the session rows where students take that course', function () {
    $student = qaStudent($this->world, '2552001');
    DB::table('subject_enrollment')->insert([
        'student_id' => $student->student_id, 'course_id' => $this->world['course_id'], 'academic_sessions_id' => $this->world['session_id'],
    ]);

    ecampusLecturerPage("2087,AMINAH,aminah@uis.edu.my,S7,PBIM3073\n")->call('importLecturers');

    $lecturerId = (int) Lecturer::where('staff_number', '2087')->value('lecturer_id');

    expect(DB::table('teaching_assignments')->where([
        'lecturer_id' => $lecturerId, 'course_id' => $this->world['course_id'], 'academic_sessions_id' => $this->world['session_id'],
    ])->value('source'))->toBe('ecampus')
        ->and(LecturerSelection::pool($this->world['course_id'], $this->world['session_id'])->pluck('lecturer_id')->all())->toBe([$lecturerId]);
});

it('lists a course suggestion as skipped while nobody takes the course in the session', function () {
    $page = ecampusLecturerPage("2087,AMINAH,aminah@uis.edu.my,S7,PBIM3073\n");

    expect($page->get('lecturerSummary')['pool']['skip_kinds'])->toHaveKey('No students in this course yet');

    $page->call('importLecturers');

    expect(DB::table('teaching_assignments')->count())->toBe(0)
        ->and(teachesIn('2087'))->toBeTrue();
});

it('never removes anyone from the session or from a course', function () {
    $lecturer = qaLecturer($this->world, '1454');
    DB::table('session_lecturers')->insert(['session_code' => '1271', 'lecturer_id' => $lecturer->lecturer_id, 'created_at' => now()]);
    DB::table('teaching_assignments')->insert([
        'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $this->world['course_id'],
        'academic_sessions_id' => $this->world['session_id'], 'assigned_at' => now(), 'source' => 'clic',
    ]);

    ecampusLecturerPage("2087,AMINAH,aminah@uis.edu.my,S7,\n")->call('importLecturers');

    expect(teachesIn('1454'))->toBeTrue()
        ->and(DB::table('teaching_assignments')->where('lecturer_id', $lecturer->lecturer_id)->exists())->toBeTrue();
});

it('skips excluded staff numbers and unknown faculties or courses', function () {
    $page = ecampusLecturerPage(
        "JK0012,COCURRICULUM,,S7,\n"
        ."2087,AMINAH,,S99,\n"
        ."2088,BAKAR,,S7,ZZZ1000\n"
    );

    $kinds = $page->get('lecturerSummary')['lecturer']['skip_kinds'];

    expect($kinds)->toHaveKey('Excluded in config/evaluation.php')
        ->and($kinds)->toHaveKey('Faculty not in SP3')
        ->and($kinds)->toHaveKey('Course not in SP3');

    $page->call('importLecturers');

    expect(Lecturer::whereIn('staff_number', ['JK0012', '2087', '2088'])->count())->toBe(0);
});

it('rejects the whole file when a session_code column names another session', function () {
    $page = ecampusLecturerPage(
        "2087,AMINAH,,S7,,1262\n",
        '1271',
        "staff_no,full_name,email,faculty_code,course_code,session_code\n",
    );

    expect($page->get('lecturerFileError'))->toContain('1262')
        ->and($page->get('lecturerShowPreview'))->toBeFalse();
});

it('refuses to apply without a preview of its own', function () {
    Storage::disk('local')->put('imports/ecampus-lecturer-999-0b6f8c1e-3c1d-4a53-9a55-0f4d1c1f9a11.json', '{}');

    Livewire::actingAs($this->admin)->test(ImportCsv::class)->call('importLecturers')->assertForbidden();
});
