<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| BLACK BOX — the admin uploads reference-data CSV files
|--------------------------------------------------------------------------
|
| Specification (steps 1–6 of the import page):
|   • A good file shows a preview, and importing it creates new records and
|     updates existing ones (matched on the code, never duplicated).
|   • A bad row is reported with its row number and a reason, and never
|     imported; good rows in the same file still are.
|   • A file that is not a CSV, is too large, or has no data rows must not
|     crash the page.
|
| Equivalence classes per file: all-valid · mixed · all-invalid · header-only ·
| empty · wrong type · over the size limit.
*/

beforeEach(function () {
    $this->world = qaWorld();
    $this->admin = qaUser('Admin');

    $this->page = fn () => Livewire::actingAs($this->admin)->test(ImportCsv::class);

    $this->csv = fn (string $body) => UploadedFile::fake()->createWithContent('data.csv', $body);

    // Every error message of every rejected row, flattened.
    $this->reasons = fn (array $errors) => collect($errors)->pluck('errors')->flatten()->implode(' | ');
});

/* =====================================================================
 * 1. FACULTY
 * ===================================================================== */

it('faculty: previews good rows, imports them, and updates a name by code', function () {
    $page = ($this->page)()->set('facultyFile', ($this->csv)("faculty_code,faculty_name\nS8,FACULTY OF LAW\nS7,EDUCATION RENAMED\n"));

    expect($page->get('facultyRows'))->toHaveCount(2)
        ->and($page->get('facultyErrors'))->toBeEmpty();

    $page->call('importFaculty');

    expect(Faculty::where('faculty_code', 'S8')->value('faculty_name'))->toBe('FACULTY OF LAW')      // created
        ->and(Faculty::where('faculty_code', 'S7')->value('faculty_name'))->toBe('EDUCATION RENAMED') // updated
        ->and(Faculty::where('faculty_code', 'S7')->count())->toBe(1);                                // not duplicated
});

it('faculty: reports a row with a missing code or name and still imports the others', function () {
    $page = ($this->page)()->set('facultyFile', ($this->csv)("faculty_code,faculty_name\nS9,GOOD\n,NO CODE\nS10,\n"));

    expect($page->get('facultyRows'))->toHaveCount(1)
        ->and($page->get('facultyErrors'))->toHaveCount(2)
        ->and(($this->reasons)($page->get('facultyErrors')))->toContain('Faculty code is required')->toContain('Faculty name is required');

    $page->call('importFaculty');

    expect(Faculty::where('faculty_code', 'S9')->exists())->toBeTrue()
        ->and(Faculty::where('faculty_code', 'S10')->exists())->toBeFalse();
});

it('faculty: skips blank lines without counting them as errors', function () {
    $page = ($this->page)()->set('facultyFile', ($this->csv)("faculty_code,faculty_name\n\nS9,GOOD\n,\n\n"));

    expect($page->get('facultyRows'))->toHaveCount(1)
        ->and($page->get('facultyErrors'))->toBeEmpty();
});

/* =====================================================================
 * 2. DEPARTMENT
 * ===================================================================== */

it('department: imports a department under an existing faculty and updates it by code', function () {
    $page = ($this->page)()->set('departmentFile', ($this->csv)("department_code,department_name,faculty_code\nJPB,JABATAN BAHASA,S7\nJPA,JABATAN PENDIDIKAN RENAMED,S7\n"));

    expect($page->get('departmentRows'))->toHaveCount(2);

    $page->call('importDepartment');

    expect(Department::where('code', 'JPB')->exists())->toBeTrue()
        ->and(Department::where('code', 'JPA')->value('name'))->toBe('JABATAN PENDIDIKAN RENAMED')
        ->and(Department::where('code', 'JPA')->count())->toBe(1);
});

it('department: rejects an unknown faculty code and says which one', function () {
    $page = ($this->page)()->set('departmentFile', ($this->csv)("department_code,department_name,faculty_code\nJXX,JABATAN X,ZZZ\n"));

    expect($page->get('departmentRows'))->toBeEmpty()
        ->and(($this->reasons)($page->get('departmentErrors')))->toContain("Faculty 'ZZZ' not found");
});

it('department: matches the faculty code whatever the letter case or spacing', function () {
    $page = ($this->page)()->set('departmentFile', ($this->csv)("department_code,department_name,faculty_code\nJXX,JABATAN X, s7 \n"));

    expect($page->get('departmentRows'))->toHaveCount(1);
});

/* =====================================================================
 * 3. PROGRAMME
 * ===================================================================== */

it('programme: imports a programme and updates an existing one by code', function () {
    $page = ($this->page)()->set('programmeFile', ($this->csv)(
        "programme_code,programme_name,level,faculty_code,programme_type_name\n"
        ."BE09,NEW PROGRAMME,Degree,S7,DIPLOMA\n"
        ."BE02,RENAMED PROGRAMME,Degree,S7,DIPLOMA\n"
    ));

    expect($page->get('programmeRows'))->toHaveCount(2);

    $page->call('importProgramme');

    expect(Programme::where('programme_code', 'BE09')->exists())->toBeTrue()
        ->and(Programme::where('programme_code', 'BE02')->value('programme_name'))->toBe('RENAMED PROGRAMME')
        ->and(Programme::where('programme_code', 'BE02')->count())->toBe(1);
});

it('programme: reports each way a row can be wrong', function () {
    $page = ($this->page)()->set('programmeFile', ($this->csv)(
        "programme_code,programme_name,level,faculty_code,programme_type_name\n"
        .",NO CODE,Degree,S7,DIPLOMA\n"                 // 2  missing code
        ."BE10,,Degree,S7,DIPLOMA\n"                    // 3  missing name
        ."BE11,X,Degree,,DIPLOMA\n"                     // 4  missing faculty
        ."BE12,X,Degree,ZZZ,DIPLOMA\n"                  // 5  unknown faculty
        ."BE13,X,Degree,S7,\n"                          // 6  missing type
        ."BE14,X,Degree,S7,MASTERS\n"                   // 7  unknown type
    ));

    $reasons = ($this->reasons)($page->get('programmeErrors'));

    expect($page->get('programmeRows'))->toBeEmpty()
        ->and($page->get('programmeErrors'))->toHaveCount(6)
        ->and($reasons)->toContain('Programme code is required')
        ->toContain('Programme name is required')
        ->toContain('Faculty code is required')
        ->toContain("Faculty 'ZZZ' not found")
        ->toContain('Programme type is required')
        ->toContain("Programme type 'MASTERS' not recognised");

    expect(collect($page->get('programmeErrors'))->pluck('row')->all())->toBe([2, 3, 4, 5, 6, 7]);   // row numbers match the file
});

/* =====================================================================
 * 4. COURSE
 * ===================================================================== */

it('course: counts new and existing courses in the preview, then imports both', function () {
    $page = ($this->page)()->set('courseFile', ($this->csv)("course_code,course_name,credit_hours\nPBIM3073,PEDAGOGI RENAMED,4\nNBWU1042,ACADEMIC WRITING,2\n"));

    $page->assertSet('courseValidCount', 2)->assertSet('courseNewCount', 1);   // PBIM3073 already exists

    $page->call('importCourse');

    expect(Course::where('course_code', 'NBWU1042')->value('credit_hours'))->toBe(2)
        ->and(Course::where('course_code', 'PBIM3073')->value('course_name'))->toBe('PEDAGOGI RENAMED')
        ->and(Course::where('course_code', 'PBIM3073')->count())->toBe(1);
});

it('course: credit hours may be blank but must be a whole number when given', function (string $hours, bool $valid) {
    $page = ($this->page)()->set('courseFile', ($this->csv)("course_code,course_name,credit_hours\nCRS100,SOME COURSE,{$hours}\n"));

    $page->assertSet('courseValidCount', $valid ? 1 : 0);

    if (! $valid) {
        expect(($this->reasons)($page->get('courseErrors')))->toContain('Credit hours must be a number');
    }
})->with([
    'blank' => ['', true],
    'zero' => ['0', true],
    'three' => ['3', true],
    'decimal' => ['2.5', false],
    'negative' => ['-1', false],
    'text' => ['abc', false],
]);

it('course: requires both a code and a name', function () {
    $page = ($this->page)()->set('courseFile', ($this->csv)("course_code,course_name,credit_hours\n,NO CODE,3\nNOCOURSENAME,,3\n"));

    $page->assertSet('courseValidCount', 0);
    expect($page->get('courseErrors'))->toHaveCount(2);
});

/* =====================================================================
 * 5. COURSE → PROGRAMME LINKS
 * ===================================================================== */

it('links: connects a course to programmes, ignoring a pair repeated in the file', function () {
    DB::table('programmes')->insert([
        'programme_code' => 'MS39', 'programme_name' => 'MS', 'level' => 'Degree',
        'faculty_id' => $this->world['faculty_id'], 'programme_type_id' => $this->world['type_id'],
    ]);

    $page = ($this->page)()->set('linkFile', ($this->csv)("course_code,programme_code\nPBIM3073,BE02\nPBIM3073,MS39\nPBIM3073,BE02\n"));

    $page->assertSet('linkValidCount', 2)->assertSet('linkNewCount', 2);

    $page->call('importLink');

    expect(DB::table('course_programme')->count())->toBe(2);
});

it('links: names the missing course or programme when a code is unknown', function () {
    $page = ($this->page)()->set('linkFile', ($this->csv)("course_code,programme_code\nNOPE101,BE02\nPBIM3073,ZZ99\nPBIM3073,BE02\n"));

    $reasons = ($this->reasons)($page->get('linkErrors'));

    $page->assertSet('linkValidCount', 1);
    expect($reasons)->toContain("Course 'NOPE101' not found")->toContain("Programme 'ZZ99' not found");
});

it('links: a file whose second column repeats the course code is rejected row by row', function () {
    // The real-world mistake: the "programme" column holds the course code.
    $page = ($this->page)()->set('linkFile', ($this->csv)("course_code,programme_code\nPBIM3073,PBIM3073\n"));

    $page->assertSet('linkValidCount', 0);
    expect(($this->reasons)($page->get('linkErrors')))->toContain("Programme 'PBIM3073' not found");
});

/* =====================================================================
 * 6. ACADEMIC SESSION
 * ===================================================================== */

it('session: imports a session and updates an existing one by code and programme type', function () {
    $page = ($this->page)()->set('sessionFile', ($this->csv)(
        "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"
        ."1272,2026/2027,2,DIPLOMA,2027-02-01,2027-06-30,2027-02-10,2027-06-20\n"
        ."1271,2026/2027,1,DIPLOMA,2026-09-01,2027-01-31,,\n"
    ));

    expect($page->get('sessionRows'))->toHaveCount(2);

    $page->call('importSession');

    expect(AcademicSession::count())->toBe(2)
        ->and(AcademicSession::where('session_code', '1272')->value('start_date'))->toStartWith('2027-02-01')
        ->and(AcademicSession::where('session_code', '1271')->value('end_date'))->toStartWith('2027-01-31');
});

it('session: reports each way a row can be wrong', function () {
    $page = ($this->page)()->set('sessionFile', ($this->csv)(
        "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"
        .",2026/2027,1,DIPLOMA,,,,\n"                                     // missing code
        ."S2,,1,DIPLOMA,,,,\n"                                            // missing year
        ."S3,2026/2027,,DIPLOMA,,,,\n"                                    // missing term
        ."S4,2026/2027,one,DIPLOMA,,,,\n"                                 // term not a number
        ."S5,2026/2027,1,MASTERS,,,,\n"                                   // unknown type
        ."S6,2026/2027,1,DIPLOMA,not-a-date,,,\n"                         // invalid date
        ."S7,2026/2027,1,DIPLOMA,2027-06-30,2027-01-01,,\n"               // start after end
    ));

    $reasons = ($this->reasons)($page->get('sessionErrors'));

    expect($page->get('sessionRows'))->toBeEmpty()
        ->and($page->get('sessionErrors'))->toHaveCount(7)
        ->and($reasons)->toContain('Session code is required')
        ->toContain('Academic year is required')
        ->toContain('Term is required')
        ->toContain("Term must be a number, got 'one'")
        ->toContain("Programme type 'MASTERS' not recognised")
        ->toContain('Invalid start_date')
        ->toContain('Start date is after end date');
});

it('session: a start date equal to the end date is allowed (boundary)', function () {
    $page = ($this->page)()->set('sessionFile', ($this->csv)(
        "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"
        ."1290,2026/2027,1,DIPLOMA,2027-01-01,2027-01-01,,\n"
    ));

    expect($page->get('sessionRows'))->toHaveCount(1);
});

/* =====================================================================
 * FILE-LEVEL CLASSES: the same for every kind of upload
 * ===================================================================== */

dataset('uploads', [
    'faculty' => ['facultyFile',    'faculty_code,faculty_name'],
    'department' => ['departmentFile', 'department_code,department_name,faculty_code'],
    'programme' => ['programmeFile',  'programme_code,programme_name,level,faculty_code,programme_type_name'],
    'course' => ['courseFile',     'course_code,course_name,credit_hours'],
    'links' => ['linkFile',       'course_code,programme_code'],
    'session' => ['sessionFile',    'session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date'],
]);

// The session upload is tested separately below: it has a known defect on empty files.
dataset('uploads without session', fn () => collect(dataset_rows_uploads())->except('session')->all());

function dataset_rows_uploads(): array
{
    return [
        'faculty' => ['facultyFile',    'faculty_code,faculty_name'],
        'department' => ['departmentFile', 'department_code,department_name,faculty_code'],
        'programme' => ['programmeFile',  'programme_code,programme_name,level,faculty_code,programme_type_name'],
        'course' => ['courseFile',     'course_code,course_name,credit_hours'],
        'links' => ['linkFile',       'course_code,programme_code'],
        'session' => ['sessionFile',    'session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date'],
    ];
}

it('does not crash on a file that has only the header row', function (string $property, string $header) {
    ($this->page)()->set($property, ($this->csv)($header."\n"))->assertHasNoErrors();
})->with('uploads without session');

it('does not crash on a completely empty file', function (string $property, string $header) {
    ($this->page)()->set($property, ($this->csv)(''));

    expect(true)->toBeTrue();   // reaching here without an exception is the assertion
})->with('uploads without session');

/*
 * Regression test for QA-01: parseSession() ended with a debug logger() call that read
 * $data / $row from the last loop pass, so a session file with no data rows raised
 * "Undefined variable $data" and the admin saw an error page.
 */
it('session: does not crash on a header-only or empty file', function (string $content) {
    ($this->page)()->set('sessionFile', ($this->csv)($content))
        ->assertHasNoErrors()
        ->assertSet('sessionShowPreview', false);
})->with([
    'header only' => ["session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"],
    'empty' => [''],
]);

it('rejects a file that is not a CSV or text file', function (string $property, string $header) {
    ($this->page)()
        ->set($property, UploadedFile::fake()->create('data.pdf', 10, 'application/pdf'))
        ->assertHasErrors($property);
})->with('uploads');

it('rejects a file over 2 MB (boundary: 2049 KB)', function (string $property, string $header) {
    ($this->page)()
        ->set($property, UploadedFile::fake()->create('big.csv', 2049, 'text/csv'))
        ->assertHasErrors($property);
})->with('uploads');

it('accepts a plain .txt file with comma-separated values', function () {
    $page = ($this->page)()->set('facultyFile', UploadedFile::fake()->createWithContent('faculty.txt', "faculty_code,faculty_name\nS9,GOOD\n"));

    expect($page->get('facultyRows'))->toHaveCount(1);
});

it('handles a file saved by Excel with a byte-order mark and Windows line endings', function () {
    $bom = "\xEF\xBB\xBF";

    $page = ($this->page)()->set('facultyFile', ($this->csv)($bom."faculty_code,faculty_name\r\nS9,GOOD\r\nS10,ALSO GOOD\r\n"));

    expect($page->get('facultyRows'))->toHaveCount(2)
        ->and($page->get('facultyRows')[0]['faculty_code'])->toBe('S9');
});

it('does not import anything when the admin presses import with no preview', function (string $method) {
    ($this->page)()->call($method);

    expect(Faculty::count())->toBe(1)      // just the fixture
        ->and(Programme::count())->toBe(1)
        ->and(Department::count())->toBe(1);
})->with(['importFaculty', 'importProgramme', 'importDepartment', 'importSession']);
