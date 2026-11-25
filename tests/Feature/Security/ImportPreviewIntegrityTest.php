<?php

use App\Livewire\Admin\Import\ImportCsv;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/Fixtures.php';

/*
 | CSV imports write only what the server parsed (audit F7, 25 Nov 2026).
 |
 | ASVS 5.0.0 2.2.2 / 8.3.1. The faculty, programme, session and department
 | previews were plain public properties, so a crafted Livewire request could
 | replace the validated rows before Import was clicked. They are #[Locked]:
 | the server fills them from the uploaded file, the browser can only read them.
 */

beforeEach(function () {
    $this->world = qaWorld();
    $this->page = fn () => Livewire::actingAs(qaUser('Admin'))->test(ImportCsv::class);
    $this->csv = fn (string $body) => UploadedFile::fake()->createWithContent('data.csv', $body);
});

it('refuses a browser rewrite of a parsed preview', function (string $property) {
    ($this->page)()->set($property, [['faculty_code' => 'EVIL', 'faculty_name' => 'INJECTED', 'row_number' => 2]]);
})->with(['facultyRows', 'programmeRows', 'sessionRows', 'departmentRows'])
    ->throws(CannotUpdateLockedPropertyException::class);

it('imports the faculty rows parsed from the file, not rows sent by the browser', function () {
    $page = ($this->page)()->set('facultyFile', ($this->csv)("faculty_code,faculty_name\nS9,FACULTY OF LAW\n"));

    try {
        $page->set('facultyRows', [['faculty_code' => 'EVIL', 'faculty_name' => 'INJECTED', 'row_number' => 2]]);
    } catch (CannotUpdateLockedPropertyException) {
        // Expected after the fix; the import below must still use the parsed rows.
    }

    $page->call('importFaculty');

    expect(Faculty::where('faculty_code', 'EVIL')->exists())->toBeFalse()
        ->and(Faculty::where('faculty_code', 'S9')->value('faculty_name'))->toBe('FACULTY OF LAW');
});

it('cannot point an imported department at another faculty through the browser', function () {
    $other = Faculty::create(['faculty_code' => 'S1', 'faculty_name' => 'OTHER']);

    $page = ($this->page)()->set('departmentFile', ($this->csv)("department_code,department_name,faculty_code\nJPB,JABATAN BAHASA,S7\n"));

    try {
        $rows = $page->get('departmentRows');
        $rows[0]['faculty_id'] = $other->faculty_id;
        $page->set('departmentRows', $rows);
    } catch (CannotUpdateLockedPropertyException) {
        //
    }

    $page->call('importDepartment');

    expect(Department::where('code', 'JPB')->value('faculty_id'))->toBe($this->world['faculty_id']);
});

it('still imports programmes and sessions exactly as previewed', function () {
    ($this->page)()
        ->set('programmeFile', ($this->csv)(
            "programme_code,programme_name,level,faculty_code,programme_type_name\n"
            ."BE09,PROGRAM BAHARU,Ijazah,S7,DIPLOMA\n"
        ))
        ->call('importProgramme');

    ($this->page)()
        ->set('sessionFile', ($this->csv)(
            "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"
            ."1281,2027/2028,1,DIPLOMA,2027-09-01,2028-01-31,,\n"
        ))
        ->call('importSession');

    expect(Programme::where('programme_code', 'BE09')->exists())->toBeTrue()
        ->and(AcademicSession::where('session_code', '1281')->exists())->toBeTrue();
});
