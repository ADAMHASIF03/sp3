<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
|--------------------------------------------------------------------------
| WHITE BOX — the private helpers and branches of the CSV import page
|--------------------------------------------------------------------------
|
| normalizeKey() and the assertSafe*Key() guards are private, so they are called
| through reflection: the point is to test the exact statements and the regular
| expressions, not just what the page happens to do with them.
*/

function callPrivate(string $method, mixed ...$args): mixed
{
    $component = new ImportCsv;
    $ref = new ReflectionMethod($component, $method);
    $ref->setAccessible(true);

    return $ref->invoke($component, ...$args);
}

/* ---------- normalizeKey(): trim · uppercase · collapse spaces · dashes ---------- */

it('normalizeKey: makes keys comparable', function (?string $in, string $out) {
    expect(callPrivate('normalizeKey', $in))->toBe($out);
})->with([
    'null' => [null, ''],
    'empty' => ['', ''],
    'lower case' => ['dip-ft', 'DIP-FT'],
    'surrounding spaces' => ['  S7  ', 'S7'],
    'double space inside' => ['FACULTY  OF   EDUCATION', 'FACULTY OF EDUCATION'],
    'tab and newline' => ["A\tB\nC", 'A B C'],
    'en dash' => ['DD–FT', 'DD-FT'],
    'em dash' => ['DD—FT', 'DD-FT'],
    'already normal' => ['DD-FT', 'DD-FT'],
]);

/* ---------- assertSafe*Key(): only this admin's own preview file names pass ---------- */

$uuid = '0b6f8c1e-3c1d-4a53-9a55-0f4d1c1f9a11';

it('the e-Campus preview key guard accepts only this admin\'s own file names', function (string $kind, string $key, bool $ok) {
    $call = fn () => callPrivate('assertSafeEcampusKey', $kind, $key, 7);

    $ok ? expect($call)->not->toThrow(HttpException::class)
        : expect($call)->toThrow(HttpException::class);
})->with([
    'student ok' => ['student', "imports/ecampus-student-7-{$uuid}.json", true],
    'lecturer ok' => ['lecturer', "imports/ecampus-lecturer-7-{$uuid}.json", true],
    'wrong kind' => ['student', "imports/ecampus-lecturer-7-{$uuid}.json", false],
    'another admin' => ['student', "imports/ecampus-student-8-{$uuid}.json", false],
    'traversal' => ['student', "imports/ecampus-student-7-{$uuid}.json/../../.env", false],
    'other folder' => ['student', "private/ecampus-student-7-{$uuid}.json", false],
    'short uuid' => ['student', 'imports/ecampus-student-7-abc.json', false],
    'wrong extension' => ['student', "imports/ecampus-student-7-{$uuid}.php", false],
    'trailing newline' => ['student', "imports/ecampus-student-7-{$uuid}.json\n.php", false],
    'unknown kind' => ['enroll', "imports/ecampus-enroll-7-{$uuid}.json", false],
]);

it('a blank preview key is refused', function (string $kind) {
    expect(fn () => callPrivate('assertSafeEcampusKey', $kind, null, 7))->toThrow(HttpException::class);
})->with(['student', 'lecturer']);

/* ---------- parser branches driven by real files ---------- */

beforeEach(function () {
    Storage::fake('local');
    $this->admin = qaUser('Admin');
    $this->world = qaWorld();
    $this->page = fn () => Livewire::actingAs($this->admin)->test(ImportCsv::class);
    $this->csv = fn (string $c) => UploadedFile::fake()->createWithContent('f.csv', $c);
});

it('parseSession: pdp dates are optional, but if present must be valid dates', function (string $pdpStart, int $errors) {
    $page = ($this->page)()->set('sessionFile', ($this->csv)(
        "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n"
        ."1290,2026/2027,1,DIPLOMA,2027-01-01,2027-06-30,{$pdpStart},\n"
    ));

    expect($page->get('sessionErrors'))->toHaveCount($errors);
})->with([
    'blank' => ['', 0],
    'valid date' => ['2027-02-01', 0],
    'nonsense' => ['not-a-date', 1],
]);

it('every parser skips a wholly blank row instead of reporting it', function (string $property, string $rowsProperty, string $errorsProperty, string $header) {
    $page = ($this->page)()->set($property, ($this->csv)($header."\n,,,,,,,\n\n"));

    expect($page->get($errorsProperty))->toBeEmpty()
        ->and($page->get($rowsProperty))->toBeEmpty();
})->with([
    'faculty' => ['facultyFile',    'facultyRows',    'facultyErrors',    'faculty_code,faculty_name'],
    'department' => ['departmentFile', 'departmentRows', 'departmentErrors', 'department_code,department_name,faculty_code'],
    'programme' => ['programmeFile',  'programmeRows',  'programmeErrors',  'programme_code,programme_name,level,faculty_code,programme_type_name'],
    'course' => ['courseFile',     'courseRows',     'courseErrors',     'course_code,course_name,credit_hours'],
]);
