<?php

use App\Support\Clic\ReferenceDataWriter;
use Database\Seeders\ProgrammeTypeSeeder;
use Illuminate\Support\Facades\DB;

/*
| "Apply reference data" writes into SP3 only — no CLiC needed, runs in CI.
*/

beforeEach(function () {
    $this->seed(ProgrammeTypeSeeder::class);
});

function referencePlan(array $overrides = []): array
{
    return array_merge([
        'faculty' => [
            ['faculty_code' => 'S7', 'faculty_name' => 'FAKULTI PENDIDIKAN'],
        ],
        'programme' => [
            ['programme_code' => 'DE03', 'programme_name' => 'DIPLOMA PENDIDIKAN', 'faculty_code' => 'S7', 'type' => 'DD-FT', 'level' => 'DIPLOMA'],
        ],
        'course' => [
            ['course_code' => 'PBIM1013', 'course_name' => 'PENGANTAR PENDIDIKAN'],
        ],
        'course_programme' => [
            ['course_code' => 'PBIM1013', 'programme_code' => 'DE03'],
        ],
        'academic_session' => [
            ['session_code' => '262', 'type' => 'DD-FT', 'academic_year' => '2026/2027', 'term' => '2'],
        ],
    ], $overrides);
}

it('adds new faculties, programmes, courses and links', function () {
    $written = (new ReferenceDataWriter())->apply(referencePlan());

    $programme = DB::table('programmes')->where('programme_code', 'DE03')->first();

    expect($written)->toBe(['faculty' => 1, 'programme' => 1, 'academic_session' => 1, 'course' => 1, 'course_programme' => 1])
        ->and($programme->level)->toBe('DIPLOMA')
        ->and($programme->faculty_id)->toBe(DB::table('faculty')->where('faculty_code', 'S7')->value('faculty_id'))
        ->and($programme->programme_type_id)->toBe(DB::table('programme_types')->where('code', 'DD-FT')->value('id'))
        ->and(DB::table('course_programme')->count())->toBe(1);
});

it('updates names but keeps SP3 level wording and credit hours', function () {
    $facultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'S7', 'faculty_name' => 'OLD NAME']);
    DB::table('programmes')->insert([
        'programme_code' => 'DE03', 'programme_name' => 'OLD', 'level' => 'Diploma',
        'faculty_id' => $facultyId, 'programme_type_id' => DB::table('programme_types')->where('code', 'DD-FT')->value('id'),
    ]);
    DB::table('courses')->insert(['course_code' => 'PBIM1013', 'course_name' => 'OLD', 'credit_hours' => 3]);

    // An update plan row carries level = null (ClicPreview drops it for existing programmes).
    (new ReferenceDataWriter())->apply(referencePlan([
        'programme' => [
            ['programme_code' => 'DE03', 'programme_name' => 'DIPLOMA PENDIDIKAN', 'faculty_code' => 'S7', 'type' => 'DD-FT', 'level' => null],
        ],
    ]));

    expect(DB::table('faculty')->where('faculty_code', 'S7')->value('faculty_name'))->toBe('FAKULTI PENDIDIKAN')
        ->and(DB::table('programmes')->where('programme_code', 'DE03')->value('programme_name'))->toBe('DIPLOMA PENDIDIKAN')
        ->and(DB::table('programmes')->where('programme_code', 'DE03')->value('level'))->toBe('Diploma')
        ->and(DB::table('courses')->where('course_code', 'PBIM1013')->value('course_name'))->toBe('PENGANTAR PENDIDIKAN')
        ->and((int) DB::table('courses')->where('course_code', 'PBIM1013')->value('credit_hours'))->toBe(3);
});

it('changes nothing more when the same plan is applied twice', function () {
    $writer = new ReferenceDataWriter();
    $writer->apply(referencePlan());
    $writer->apply(referencePlan());

    expect(DB::table('faculty')->count())->toBe(1)
        ->and(DB::table('programmes')->count())->toBe(1)
        ->and(DB::table('academic_sessions')->count())->toBe(1)
        ->and(DB::table('courses')->count())->toBe(1)
        ->and(DB::table('course_programme')->count())->toBe(1);
});

it('never deletes SP3 rows that are not in the plan', function () {
    DB::table('courses')->insert(['course_code' => 'OLD1013', 'course_name' => 'ONLY IN SP3', 'credit_hours' => 3]);

    (new ReferenceDataWriter())->apply(referencePlan());

    expect(DB::table('courses')->where('course_code', 'OLD1013')->exists())->toBeTrue();
});

it('writes nothing at all when one programme cannot be placed', function () {
    // Faculty ZZ exists nowhere, so the programme step throws — the faculty
    // and course written before it must be rolled back.
    expect(fn () => (new ReferenceDataWriter())->apply(referencePlan([
        'programme' => [
            ['programme_code' => 'DE03', 'programme_name' => 'X', 'faculty_code' => 'ZZ', 'type' => 'DD-FT', 'level' => 'DIPLOMA'],
        ],
    ])))->toThrow(RuntimeException::class);

    expect(DB::table('faculty')->count())->toBe(0)
        ->and(DB::table('programmes')->count())->toBe(0)
        ->and(DB::table('courses')->count())->toBe(0);
});

it('creates a new session row closed, with status N', function () {
    (new ReferenceDataWriter())->apply(referencePlan());

    $row = DB::table('academic_sessions')->where('session_code', '262')->first();

    expect($row->academic_year)->toBe('2026/2027')
        ->and((int) $row->term)->toBe(2)
        ->and($row->status)->toBe('N')
        ->and($row->evaluation_open)->toBe('N')
        ->and($row->programme_type_id)->toBe(DB::table('programme_types')->where('code', 'DD-FT')->value('id'));
});

it('never touches the admin\'s status, dates or evaluation window on an existing session row', function () {
    DB::table('academic_sessions')->insert([
        'session_code' => '262', 'academic_year' => '2025/2026', 'term' => 2,
        'programme_type_id' => DB::table('programme_types')->where('code', 'DD-FT')->value('id'),
        'status' => 'Y', 'evaluation_open' => 'Y',
        'start_date' => '2026-11-02', 'end_date' => '2027-03-01',
        'pdp_start_date' => '2026-11-02', 'pdp_end_date' => '2027-02-05',
    ]);

    (new ReferenceDataWriter())->apply(referencePlan());

    $row = DB::table('academic_sessions')->where('session_code', '262')->first();

    expect(DB::table('academic_sessions')->count())->toBe(1)
        ->and($row->academic_year)->toBe('2026/2027')
        ->and($row->status)->toBe('Y')
        ->and($row->evaluation_open)->toBe('Y')
        ->and($row->start_date)->toBe('2026-11-02')
        ->and($row->pdp_end_date)->toBe('2027-02-05');
});
