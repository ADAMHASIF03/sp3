<?php

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\StudentLecturerAssignment;
use App\Models\Subject_Enrollment;
use App\Models\Teaching_Assigment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

const ENROLL_HEADER = "semester_id,course_code,staff_no,lecturer_name,lecturer_faculty,matric_no,student_name,program_code,jbtn\n";

function enrollCsv(string $body): UploadedFile
{
    return UploadedFile::fake()->createWithContent('enrollment.csv', ENROLL_HEADER.$body);
}

/** Row for the fixture world: session 1271, course PBIM3073, faculty S7, programme BE02. */
function enrollRow(string $matric, string $staff = '1454', string $course = 'PBIM3073', string $programme = 'BE02', string $session = '1271'): string
{
    return "{$session},{$course},{$staff},LECTURER {$staff},S7,{$matric},STUDENT {$matric},{$programme},\n";
}

beforeEach(function () {
    Storage::fake('local');

    $admin = User::create(['name' => 'Admin', 'email' => 'admin@uis.edu.my', 'password' => null]);
    $admin->forceFill(['role' => 'Admin'])->save();
    $this->admin = $admin->fresh();

    // Reference data the enrollment file points at (steps 1–6 of the import page).
    $typeId = DB::table('programme_types')->insertGetId(['name' => 'DIPLOMA', 'code' => 'DD-FT', 'upstream_code' => 1]);
    $this->facultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S7', 'faculty_name' => 'FACULTY OF EDUCATION']);
    DB::table('programmes')->insert([
        'programme_code' => 'BE02', 'programme_name' => 'PENDIDIKAN', 'level' => 'Degree',
        'faculty_id' => $this->facultyId, 'programme_type_id' => $typeId,
    ]);
    $this->programmeId = (int) DB::table('programmes')->where('programme_code', 'BE02')->value('programme_id');
    DB::table('courses')->insert(['course_code' => 'PBIM3073', 'course_name' => 'PEDAGOGI', 'credit_hours' => 3]);
    DB::table('courses')->insert(['course_code' => 'PBIM3083', 'course_name' => 'KURIKULUM', 'credit_hours' => 3]);
    DB::table('academic_sessions')->insert([
        'session_code' => '1271', 'academic_year' => '2026/2027', 'term' => 1, 'programme_type_id' => $typeId,
        'status' => 'Y', 'evaluation_open' => 'N',
    ]);
});

function enrollPreview(string $body)
{
    return Livewire::actingAs(test()->admin)
        ->test(ImportCsv::class)
        ->set('enrollFile', enrollCsv($body));
}

it('counts what would be added, what is already there, and what is rejected', function () {
    // First load: two pairings go in.
    enrollPreview(enrollRow('23BE001').enrollRow('23BE002'))->call('importEnroll');

    // Second file: those two again, one new pairing, one unknown course, one unknown programme.
    enrollPreview(
        enrollRow('23BE001')
        .enrollRow('23BE002')
        .enrollRow('23BE003')
        .enrollRow('23BE004', course: 'NOPE101')
        .enrollRow('23BE005', programme: 'ZZ99')
    )
        ->assertSet('enrollShowPreview', true)
        ->assertSet('enrollNewRowCount', 1)
        ->assertSet('enrollUnchangedRowCount', 2)
        ->assertSet('enrollErrorCount', 2)
        ->assertSet('enrollValidCount', 3);
});

it('explains rejected rows by naming the missing course and programme codes', function () {
    $component = enrollPreview(
        enrollRow('23BE004', course: 'NOPE101')
        .enrollRow('23BE005', course: 'NOPE101')
        .enrollRow('23BE006', programme: 'ZZ99')
        .enrollRow('23BE007', session: '9999')
    );

    $missing = collect($component->get('enrollMissing'))->keyBy('title');

    $courses = $missing->first(fn ($m) => str_starts_with($m['title'], 'Courses'));
    expect($courses['distinct'])->toBe(1)
        ->and($courses['rows'])->toBe(2)
        ->and($courses['items'][0])->toBe(['label' => 'NOPE101', 'rows' => 2]);

    $programmes = $missing->first(fn ($m) => str_starts_with($m['title'], 'Programmes'));
    expect($programmes['items'][0]['label'])->toBe('ZZ99');

    $sessions = $missing->first(fn ($m) => str_starts_with($m['title'], 'Academic sessions'));
    expect($sessions['items'][0]['label'])->toStartWith('9999');

    $component->assertSet('enrollErrorCount', 4)
        ->assertSet('enrollNewRowCount', 0)
        ->assertSee('Not found in the system')
        ->assertSee('NOPE101')
        ->assertSee('ZZ99');
});

it('breaks the preview down per record type', function () {
    // Student 23BE001 and lecturer 1454 exist already; the second course is new for them.
    enrollPreview(enrollRow('23BE001'))->call('importEnroll');

    $stats = enrollPreview(enrollRow('23BE001').enrollRow('23BE001', course: 'PBIM3083').enrollRow('23BE002'))
        ->get('enrollStats');

    expect($stats['students'])->toBe(['new' => 1, 'updated' => 0, 'unchanged' => 1])
        ->and($stats['lecturers'])->toBe(['new' => 0, 'updated' => 0, 'unchanged' => 1])
        ->and($stats['assignments'])->toBe(['new' => 1, 'updated' => 0, 'unchanged' => 1])
        ->and($stats['enrollments'])->toBe(['new' => 2, 'updated' => 0, 'unchanged' => 1])
        ->and($stats['pairings'])->toBe(['new' => 2, 'updated' => 0, 'unchanged' => 1]);
});

it('creates the accounts, enrollments, assignments and pairings on import', function () {
    enrollPreview(enrollRow('23BE001').enrollRow('23BE002'))
        ->assertSee('Teaching assignments')
        ->assertSet('enrollNewRowCount', 2)
        ->call('importEnroll')
        ->assertSet('enrollShowPreview', false);

    expect(Student::count())->toBe(2)
        ->and(Lecturer::count())->toBe(1)
        ->and(Teaching_Assigment::count())->toBe(1)
        ->and(Subject_Enrollment::count())->toBe(2)
        ->and(StudentLecturerAssignment::count())->toBe(2);

    $lecturer = Lecturer::first();
    expect($lecturer->staff_number)->toBe('1454')
        ->and($lecturer->faculty_id)->toBe($this->facultyId)
        ->and($lecturer->user->role)->toBe('Lecturer')
        ->and($lecturer->user->email)->toBeNull()
        ->and(Student::first()->user->role)->toBe('Student');
});

it('is harmless to upload the same file twice', function () {
    $csv = enrollRow('23BE001').enrollRow('23BE002');

    enrollPreview($csv)->call('importEnroll');

    enrollPreview($csv)
        ->assertSet('enrollNewRowCount', 0)
        ->assertSet('enrollUnchangedRowCount', 2)
        ->assertSet('enrollCacheKey', null);   // nothing to write → no preview file at all

    expect(Student::count())->toBe(2)
        ->and(User::where('role', 'Student')->count())->toBe(2)
        ->and(StudentLecturerAssignment::count())->toBe(2);
});

it('does not rewrite teaching assignments that already exist', function () {
    enrollPreview(enrollRow('23BE001'))->call('importEnroll');
    Teaching_Assigment::query()->update(['assigned_at' => '2026-01-01 08:00:00']);

    enrollPreview(enrollRow('23BE001').enrollRow('23BE002'))->call('importEnroll');

    expect(Teaching_Assigment::count())->toBe(1)
        ->and((string) Teaching_Assigment::first()->assigned_at)->toStartWith('2026-01-01');
});

it('counts a repeated row inside the file once and reports it as a duplicate', function () {
    enrollPreview(enrollRow('23BE001').enrollRow('23BE001').enrollRow('23BE002'))
        ->assertSet('enrollNewRowCount', 2)
        ->assertSet('enrollDuplicateRowCount', 1)
        ->assertSet('enrollErrorCount', 0)
        ->call('importEnroll');

    expect(StudentLecturerAssignment::count())->toBe(2);
});

it('fills in the faculty of an existing lecturer that has none, and reports it as updated', function () {
    $user = User::create(['name' => 'Old Lecturer', 'email' => null, 'password' => null]);
    $user->forceFill(['role' => 'Lecturer'])->save();
    $lecturer = Lecturer::create(['staff_number' => '1454', 'users_id' => $user->id]);

    $component = enrollPreview(enrollRow('23BE001'));

    expect($component->get('enrollStats')['lecturers'])->toBe(['new' => 0, 'updated' => 1, 'unchanged' => 0]);

    $component->call('importEnroll');

    expect($lecturer->fresh()->faculty_id)->toBe($this->facultyId)
        ->and(Lecturer::count())->toBe(1);
});

it('matches lecturers on staff number regardless of leading zeros', function () {
    $user = User::create(['name' => 'Padded', 'email' => null, 'password' => null]);
    $user->forceFill(['role' => 'Lecturer'])->save();
    Lecturer::create(['staff_number' => '132', 'users_id' => $user->id, 'faculty_id' => $this->facultyId]);

    $stats = enrollPreview(enrollRow('23BE001', staff: '0132'))->get('enrollStats');

    expect($stats['lecturers'])->toBe(['new' => 0, 'updated' => 0, 'unchanged' => 1]);
});

it('stores only the rows that add something in the preview file', function () {
    enrollPreview(enrollRow('23BE001'))->call('importEnroll');

    $component = enrollPreview(enrollRow('23BE001').enrollRow('23BE002'));

    $stored = json_decode(Storage::disk('local')->get($component->get('enrollCacheKey')), true);

    expect($stored)->toHaveCount(1)
        ->and($stored[0]['matric_number'])->toBe('23BE002');
});

it('deletes the preview file when the admin cancels', function () {
    $component = enrollPreview(enrollRow('23BE001'));
    $key = $component->get('enrollCacheKey');

    Storage::disk('local')->assertExists($key);

    $component->call('cancelEnroll')->assertSet('enrollShowPreview', false);

    Storage::disk('local')->assertMissing($key);
});

it('rejects a whole file made of blank lines without erroring', function () {
    enrollPreview(",,,,,,,,\n\n")
        ->assertSet('enrollShowPreview', true)
        ->assertSet('enrollValidCount', 0)
        ->assertSet('enrollErrorCount', 0);
});

it('forbids a non-admin from opening the import page', function () {
    $user = User::create(['name' => 'Lect', 'email' => 'l@uis.edu.my', 'password' => null]);
    $user->forceFill(['role' => 'Lecturer'])->save();

    Livewire::actingAs($user->fresh())->test(ImportCsv::class)->assertForbidden();
});

it('refuses a tampered import reference', function () {
    Livewire::actingAs($this->admin)
        ->test(ImportCsv::class)
        ->set('enrollShowPreview', true)
        ->call('importEnroll')
        ->assertForbidden();
});

it('adds nothing twice when the preview is stale by the time it is imported', function () {
    $component = enrollPreview(enrollRow('23BE001'));

    // Someone else imports the same pairing first; the preview is now stale.
    enrollPreview(enrollRow('23BE001'))->call('importEnroll');
    $students = Student::count();

    $component->call('importEnroll');

    expect(Student::count())->toBe($students)
        ->and(StudentLecturerAssignment::count())->toBe(1);
});
