<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Livewire\Admin\Import\ImportCsv;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

    // The department the enrolment template's sample row names.
    DB::table('departments')->insert([
        'faculty_id' => $this->world['faculty_id'], 'code' => 'JPK', 'name' => 'JABATAN PERAKAUNAN',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->page = fn () => Livewire::actingAs($this->admin)->test(ImportCsv::class);

    $this->template = function (string $type): string {
        $download = ($this->page)()->call('downloadTemplate', $type)->effects['download'];

        return base64_decode($download['content']);
    };
});

it('the enrolment template imports cleanly when the reference data exists', function () {
    $csv = ($this->template)('enrollment');

    ($this->page)()
        ->set('enrollFile', UploadedFile::fake()->createWithContent('enrollment.csv', $csv))
        ->assertSet('enrollErrorCount', 0)
        ->assertSet('enrollNewRowCount', 1);
});

it('the enrolment template uses the column names the importer looks for', function () {
    $header = strtolower(trim(strtok(($this->template)('enrollment'), "\n")));

    expect(explode(',', $header))->toBe([
        'semester_id', 'course_code', 'staff_no', 'lecturer_name', 'lecturer_faculty',
        'matric_no', 'student_name', 'program_code', 'jbtn',
    ]);
});
