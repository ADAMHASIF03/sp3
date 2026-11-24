<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Admin → Import → e-Campus students (week 11).
|
| The file goes through the same writer as the CLiC fetch
| (StudentEnrolmentWriter), so an e-Campus student ends up exactly like a
| CLiC one: an account with no password, enrolled under the session row of
| their programme type, choosing their own lecturers.
|
| What a CSV must never do: touch students who are not in it, sign anyone
| out, or half-apply a row whose course / programme / session is unknown.
|
| qaWorld(): programme BE02 (DD-FT), course PBIM3073, session 1271 / DD-FT.
*/

const ECAMPUS_STUDENT_HEADER = "matric_no,full_name,email,programme_code,course_code\n";

function ecampusStudentCsv(string $body, string $header = ECAMPUS_STUDENT_HEADER): UploadedFile
{
    return UploadedFile::fake()->createWithContent('ecampus-students.csv', $header.$body);
}

function ecampusStudentPage(string $body, string $session = '1271', string $header = ECAMPUS_STUDENT_HEADER)
{
    return Livewire::actingAs(test()->admin)
        ->test(ImportCsv::class)
        ->set('ecampusSession', $session)
        ->set('studentFile', ecampusStudentCsv($body, $header));
}

function enrolled(string $matric, string $course = 'PBIM3073', ?int $sessionId = null): bool
{
    return DB::table('subject_enrollment as se')
        ->join('student as st', 'st.student_id', '=', 'se.student_id')
        ->join('courses as c', 'c.course_id', '=', 'se.course_id')
        ->where('st.matric_number', $matric)
        ->where('c.course_code', $course)
        ->when($sessionId, fn ($q) => $q->where('se.academic_sessions_id', $sessionId))
        ->exists();
}

beforeEach(function () {
    Storage::fake('local');

    $this->admin = qaUser('Admin');
    // A session that already uses student lecturer choice, like one the CLiC fetch brought in.
    $this->world = qaWorld(['student_selection' => true]);

    DB::table('courses')->insert(['course_code' => 'PBIM3083', 'course_name' => 'KURIKULUM', 'credit_hours' => 3]);
});

/* ---------- what an import creates ---------- */

it('creates a new student with no password and enrols them under their programme type row', function () {
    ecampusStudentPage(
        "2552001,NURUL SYAFIQAH BINTI OTHMAN,2552001@student.uis.edu.my,BE02,PBIM3073\n"
        ."2552001,NURUL SYAFIQAH BINTI OTHMAN,2552001@student.uis.edu.my,BE02,PBIM3083\n"
    )
        ->assertSet('studentShowPreview', true)
        ->assertSet('studentFileError', null)
        ->call('importStudents')
        ->assertHasNoErrors();

    $student = Student::where('matric_number', '2552001')->firstOrFail();
    $user    = User::findOrFail($student->users_id);

    expect($user->role)->toBe('Student')
        ->and($user->password)->toBeNull()
        ->and($user->email)->toBe('2552001@student.uis.edu.my')
        ->and($user->name)->toBe('NURUL SYAFIQAH BINTI OTHMAN')
        ->and($student->programme_id)->toBe($this->world['programme_id'])
        ->and(enrolled('2552001', 'PBIM3073', $this->world['session_id']))->toBeTrue()
        ->and(enrolled('2552001', 'PBIM3083', $this->world['session_id']))->toBeTrue()
        // Students choose their own lecturers: the import never pairs them.
        ->and(DB::table('student_lecturer_assignments')->count())->toBe(0);
});

it('puts a part-time student under the DD-PT row of the same session code', function () {
    $ptType = DB::table('programme_types')->insertGetId(['name' => 'DIPLOMA PT', 'code' => 'DD-PT', 'upstream_code' => 2]);
    DB::table('programmes')->insert([
        'programme_code' => 'BE03', 'programme_name' => 'PENDIDIKAN PT', 'level' => 'Degree',
        'faculty_id' => $this->world['faculty_id'], 'programme_type_id' => $ptType,
    ]);
    $ptSession = DB::table('academic_sessions')->insertGetId([
        'session_code' => '1271', 'academic_year' => '2026/2027', 'term' => 1,
        'programme_type_id' => $ptType, 'status' => 'Y', 'evaluation_open' => 'Y', 'student_selection' => true,
    ]);

    ecampusStudentPage("2552009,PT STUDENT,pt@student.uis.edu.my,BE03,PBIM3073\n")->call('importStudents');

    expect(enrolled('2552009', 'PBIM3073', $ptSession))->toBeTrue()
        ->and(enrolled('2552009', 'PBIM3073', $this->world['session_id']))->toBeFalse();
});

it('previewing writes nothing', function () {
    ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n")
        ->assertSet('studentShowPreview', true);

    expect(Student::count())->toBe(0)
        ->and(DB::table('subject_enrollment')->count())->toBe(0);
});

it('updates an existing student but never wipes their email with a blank one', function () {
    $student = qaStudent($this->world, '2552001');
    $before  = $student->user->email;

    ecampusStudentPage("2552001,NEW NAME,,BE02,PBIM3073\n")->call('importStudents');

    $user = $student->user->fresh();

    expect($user->name)->toBe('NEW NAME')
        ->and($user->email)->toBe($before)
        ->and(Student::where('matric_number', '2552001')->count())->toBe(1);
});

it('does not take an email that already belongs to another account', function () {
    qaUser('Lecturer', 'taken@uis.edu.my');

    $page = ecampusStudentPage("2552001,ALI,taken@uis.edu.my,BE02,PBIM3073\n");

    expect($page->get('studentSummary')['student']['flag_kinds'])->toHaveKey('Email used by another SP3 account');

    $page->call('importStudents');

    $user = Student::where('matric_number', '2552001')->firstOrFail()->user;

    expect($user->email)->toBeNull();
});

/* ---------- scope: only the students in the file ---------- */

it('never touches students who are not in the file', function () {
    $lecturer = qaLecturer($this->world);
    $clicOne  = qaStudent($this->world, 'CLIC001');
    qaEnrol($clicOne, $lecturer, $this->world);

    ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n")->call('importStudents');

    expect(enrolled('CLIC001'))->toBeTrue()
        ->and(DB::table('student_lecturer_assignments')->where('student_id', $clicOne->student_id)->exists())->toBeTrue()
        ->and($clicOne->user->fresh()->deactivated_at)->toBeNull();
});

it('never signs anyone out and never switches a switched-off account back on', function () {
    $off = qaStudent($this->world, '2552001');
    $off->user->forceFill(['deactivated_at' => now(), 'deactivated_reason' => 'Admin'])->save();

    $page = ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n");

    expect($page->get('studentSummary')['student']['flag_kinds'])->toHaveKey('Account is switched off');

    $page->call('importStudents');

    expect($off->user->fresh()->deactivated_at)->not->toBeNull()
        ->and(enrolled('2552001'))->toBeTrue();
});

it('removes a dropped course for a student in the file, unless it was already evaluated', function () {
    $lecturer = qaLecturer($this->world);
    $student  = qaStudent($this->world, '2552001');
    qaEnrol($student, $lecturer, $this->world);   // PBIM3073, with a lecturer choice

    $kurikulum = (int) DB::table('courses')->where('course_code', 'PBIM3083')->value('course_id');
    DB::table('subject_enrollment')->insert(['student_id' => $student->student_id, 'course_id' => $kurikulum, 'academic_sessions_id' => $this->world['session_id']]);
    DB::table('evaluation')->insert([
        'student_id' => $student->student_id, 'lecturer_id' => $lecturer->lecturer_id, 'course_id' => $kurikulum,
        'academic_sessions_id' => $this->world['session_id'], 'question_id' => 1, 'score' => 4,
    ]);

    // The file now has neither course for this student: they enrol in a new one instead.
    DB::table('courses')->insert(['course_code' => 'PBIM3093', 'course_name' => 'TAKSIRAN', 'credit_hours' => 3]);

    $page = ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3093\n");

    expect($page->get('studentSummary')['enrolment']['removed'])->toBe(1);

    $page->call('importStudents');

    expect(enrolled('2552001', 'PBIM3073'))->toBeFalse()                // dropped, no evaluation: removed
        ->and(enrolled('2552001', 'PBIM3083'))->toBeTrue()                // evaluated: kept
        ->and(enrolled('2552001', 'PBIM3093'))->toBeTrue()
        ->and(DB::table('evaluation')->count())->toBe(1)
        ->and(DB::table('student_lecturer_assignments')->where('student_id', $student->student_id)->count())->toBe(0)
        ->and(DB::table('student_lecturer_assignment_logs')->where('action', 'remove')->value('reason'))->toStartWith('e-Campus CSV:');
});

it('keeps every enrolment of a student whose rows in the file have an error', function () {
    $lecturer = qaLecturer($this->world);
    $student  = qaStudent($this->world, '2552001');
    qaEnrol($student, $lecturer, $this->world);

    // PBIM9999 is unknown: the student's other enrolments must not be read as "dropped".
    ecampusStudentPage(
        "2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3083\n"
        ."2552001,ALI,ali@student.uis.edu.my,BE02,PBIM9999\n"
    )->call('importStudents');

    expect(enrolled('2552001', 'PBIM3073'))->toBeTrue()
        ->and(enrolled('2552001', 'PBIM3083'))->toBeTrue();
});

/* ---------- rows that cannot be applied ---------- */

it('skips and lists rows whose programme or course is not in SP3', function () {
    $page = ecampusStudentPage(
        "2552001,ALI,ali@student.uis.edu.my,XX99,PBIM3073\n"
        ."2552002,ABU,abu@student.uis.edu.my,BE02,ZZZ1000\n"
        ."2552003,AMIN,amin@student.uis.edu.my,BE02,PBIM3073\n"
    );

    $kinds = $page->get('studentSummary')['student']['skip_kinds'] + $page->get('studentSummary')['enrolment']['skip_kinds'];

    expect($kinds)->toHaveKey('Programme not in SP3')
        ->and($kinds)->toHaveKey('Course not in SP3');

    $page->call('importStudents');

    expect(Student::where('matric_number', '2552001')->exists())->toBeFalse()
        ->and(enrolled('2552002', 'ZZZ1000'))->toBeFalse()
        ->and(enrolled('2552003'))->toBeTrue();
});

it('rejects a student who appears with two different programmes', function () {
    DB::table('programmes')->insert([
        'programme_code' => 'BE05', 'programme_name' => 'LAIN', 'level' => 'Degree',
        'faculty_id' => $this->world['faculty_id'], 'programme_type_id' => $this->world['type_id'],
    ]);

    $page = ecampusStudentPage(
        "2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n"
        ."2552001,ALI,ali@student.uis.edu.my,BE05,PBIM3083\n"
    );

    expect($page->get('studentSummary')['student']['skip_kinds'])->toHaveKey('Different details on different rows');

    $page->call('importStudents');

    expect(Student::where('matric_number', '2552001')->exists())->toBeFalse();
});

it('rejects the whole file when a session_code column names another session', function () {
    $page = ecampusStudentPage(
        "2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073,1271\n"
        ."2552002,ABU,abu@student.uis.edu.my,BE02,PBIM3073,1262\n",
        '1271',
        "matric_no,full_name,email,programme_code,course_code,session_code\n",
    );

    expect($page->get('studentFileError'))->toContain('1262')
        ->and($page->get('studentShowPreview'))->toBeFalse();

    $page->call('importStudents')->assertForbidden();

    expect(Student::count())->toBe(0);
});

it('rejects a file without the required columns', function () {
    $page = ecampusStudentPage("2552001,ALI\n", '1271', "matric_no,full_name\n");

    expect($page->get('studentFileError'))->toContain('programme_code')
        ->and($page->get('studentShowPreview'))->toBeFalse();
});

it('skips rows whose status is not an active one when the file has a status column', function () {
    config(['evaluation.ecampus_active_statuses' => ['AKTIF']]);

    $page = ecampusStudentPage(
        "2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073,AKTIF\n"
        ."2552002,ABU,abu@student.uis.edu.my,BE02,PBIM3073,TANGGUH\n",
        '1271',
        "matric_no,full_name,email,programme_code,course_code,status\n",
    );

    expect($page->get('studentSummary')['student']['skip_kinds'])->toHaveKey('Not studying (TANGGUH)');

    $page->call('importStudents');

    expect(enrolled('2552001'))->toBeTrue()
        ->and(Student::where('matric_number', '2552002')->exists())->toBeFalse();
});

it('writes nothing when SP3 changed between the preview and the import', function () {
    $page = ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3083\n");

    // The course is deleted after the preview was made.
    DB::table('courses')->where('course_code', 'PBIM3083')->delete();

    $page->call('importStudents')
        ->assertSet('studentShowPreview', false)
        ->assertSet('studentKey', null);

    // One transaction: the student is not half-created without the enrolment.
    expect(Student::where('matric_number', '2552001')->exists())->toBeFalse();
});

/* ---------- the session ---------- */

it('only accepts a session that exists in SP3', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('ecampusSession', '9999')
        ->assertHasErrors('ecampusSession');
});

it('asks for the session before reading the file', function () {
    $page = Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('studentFile', ecampusStudentCsv("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n"));

    expect($page->get('studentFileError'))->toContain('session')
        ->and($page->get('studentShowPreview'))->toBeFalse();
});

it('turns on student lecturer choice for a session row that has no enrolments yet', function () {
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['student_selection' => false]);

    ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n")->call('importStudents');

    expect((bool) DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->value('student_selection'))->toBeTrue()
        ->and(enrolled('2552001'))->toBeTrue();
});

it('leaves an older pre-assigned session alone and skips its students', function () {
    DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->update(['student_selection' => false]);
    qaEnrol(qaStudent($this->world, 'OLD001'), qaLecturer($this->world), $this->world);

    $page = ecampusStudentPage("2552001,ALI,ali@student.uis.edu.my,BE02,PBIM3073\n");

    expect($page->get('studentSummary')['student']['skip_kinds'])->toHaveKey('Session row uses pre-assigned lecturers');

    $page->call('importStudents');

    expect((bool) DB::table('academic_sessions')->where('academic_sessions_id', $this->world['session_id'])->value('student_selection'))->toBeFalse()
        ->and(Student::where('matric_number', '2552001')->exists())->toBeFalse();
});

/* ---------- access ---------- */

it('refuses non-admins', function (string $role) {
    Livewire::actingAs(qaUser($role))->test(ImportCsv::class)->assertForbidden();
})->with(['Student', 'Lecturer']);

it('refuses to apply without a preview of its own', function () {
    // A valid-looking preview file of somebody else's sits on disk; this page was never given its key.
    Storage::disk('local')->put('imports/ecampus-student-999-0b6f8c1e-3c1d-4a53-9a55-0f4d1c1f9a11.json', '{}');

    Livewire::actingAs($this->admin)->test(ImportCsv::class)->call('importStudents')->assertForbidden();
});

it('does not let the browser choose the preview file', function () {
    expect(fn () => Livewire::actingAs($this->admin)->test(ImportCsv::class)
        ->set('studentKey', 'imports/ecampus-student-1-x.json'))
        ->toThrow(Exception::class);
});
