<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The sample files an admin downloads from the import page are the only
 * documentation of the format. A template that its own importer rejects is a
 * trap, so each template is downloaded and fed straight back in.
 */

beforeEach(function () {
    Storage::fake('local');

    $this->admin = qaUser('Admin');
    $this->world = qaWorld();   // session 1271, course PBIM3073, programme BE02, faculty S7


    $this->page = fn () => Livewire::actingAs($this->admin)->test(ImportCsv::class);

    $this->template = function (string $type): string {
        $download = ($this->page)()->call('downloadTemplate', $type)->effects['download'];

        return base64_decode($download['content']);
    };
});

it('the e-Campus student template imports cleanly when the reference data exists', function () {
    ($this->page)()
        ->set('ecampusSession', '1271')
        ->set('studentFile', UploadedFile::fake()->createWithContent('students.csv', ($this->template)('ecampus_student')))
        ->assertSet('studentFileError', null)
        ->assertSet('studentShowPreview', true)
        ->assertSet('studentSummary.student.new', 1)
        ->assertSet('studentSummary.student.skipped', 0)
        ->assertSet('studentSummary.enrolment.new', 1);
});

it('the e-Campus lecturer template imports cleanly when the reference data exists', function () {
    ($this->page)()
        ->set('ecampusSession', '1271')
        ->set('lecturerFile', UploadedFile::fake()->createWithContent('lecturers.csv', ($this->template)('ecampus_lecturer')))
        ->assertSet('lecturerFileError', null)
        ->assertSet('lecturerShowPreview', true)
        ->assertSet('lecturerSummary.lecturer.new', 1)
        ->assertSet('lecturerSummary.lecturer.skipped', 0);
});

it('the e-Campus templates use the column names the importer looks for', function (string $type, array $columns) {
    $header = strtolower(trim(strtok(($this->template)($type), "\n")));

    expect(explode(',', $header))->toBe($columns);
})->with([
    'students'  => ['ecampus_student', ['matric_no', 'full_name', 'email', 'programme_code', 'course_code']],
    'lecturers' => ['ecampus_lecturer', ['staff_no', 'full_name', 'email', 'faculty_code', 'course_code']],
]);

it('the old enrolment and email templates are gone', function (string $type) {
    expect(($this->template)($type))->toBe('');
})->with(['enrollment', 'email']);
