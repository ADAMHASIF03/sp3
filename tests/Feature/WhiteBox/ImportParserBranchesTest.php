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

it('the enrol/email preview key guards accept only their own pattern', function (string $method, string $key, bool $ok) {
    $run = fn () => callPrivate($method, $key);

    $ok ? expect($run)->not->toThrow(Throwable::class)
        : expect($run)->toThrow(HttpException::class);
})->with([
    'enroll ok' => ['assertSafeEnrollKey', "imports/enroll-7-{$uuid}.json", true],
    'enroll wrong kind' => ['assertSafeEnrollKey', "imports/email-7-{$uuid}.json", false],
    'enroll traversal' => ['assertSafeEnrollKey', "imports/enroll-7-{$uuid}.json/../../.env", false],
    'enroll other folder' => ['assertSafeEnrollKey', "private/enroll-7-{$uuid}.json", false],
    'enroll no user id' => ['assertSafeEnrollKey', "imports/enroll--{$uuid}.json", false],
    'enroll short uuid' => ['assertSafeEnrollKey', 'imports/enroll-7-abc.json', false],
    'enroll wrong extension' => ['assertSafeEnrollKey', "imports/enroll-7-{$uuid}.php", false],
    'enroll trailing newline' => ['assertSafeEnrollKey', "imports/enroll-7-{$uuid}.json\n.php", false],
    'email ok' => ['assertSafeEmailKey', "imports/email-7-{$uuid}.json", true],
    'email wrong kind' => ['assertSafeEmailKey', "imports/enroll-7-{$uuid}.json", false],
    'email traversal' => ['assertSafeEmailKey', "imports/email-7-{$uuid}.json/../x", false],
]);

it('the preview key guards refuse null', function (string $method) {
    expect(fn () => callPrivate($method, null))->toThrow(HttpException::class);
})->with(['assertSafeEnrollKey', 'assertSafeEmailKey']);

/* ---------- the locked cache-key property cannot be replaced by the browser ---------- */

it('the enrolment cache key property is locked against client writes', function () {
    $admin = qaUser('Admin');

    expect(fn () => Livewire::actingAs($admin)->test(ImportCsv::class)->set('enrollCacheKey', 'imports/enroll-1-x.json'))
        ->toThrow(Exception::class, 'Cannot update locked property');
});

/* ---------- a preview file belonging to another admin ---------- */

it('importEnroll refuses a key that is well-formed but not from this component', function () {
    // A valid-looking file of somebody else's sits on disk; the component was never given its key.
    Storage::disk('local')->put('imports/enroll-999-0b6f8c1e-3c1d-4a53-9a55-0f4d1c1f9a11.json', '[]');

    ($this->page)()->call('importEnroll')->assertForbidden();
});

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
