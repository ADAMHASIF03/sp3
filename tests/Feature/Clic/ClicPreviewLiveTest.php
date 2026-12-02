<?php

use App\Jobs\ApplyClicEnrolment;
use App\Jobs\ApplyClicReference;
use App\Jobs\PreviewClicFetch;
use App\Models\ClicFetchRun;
use App\Models\User;
use App\Support\Clic\ClicPreview;
use App\Support\Clic\ClicReader;
use Database\Seeders\ProgrammeTypeSeeder;
use Illuminate\Support\Facades\DB;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
|--------------------------------------------------------------------------
| Against the REAL CLiC database — local only
|--------------------------------------------------------------------------
| CI excludes this group (tests.yml: --exclude-group=clic) because GitHub
| cannot reach CLiC. Run it on a machine that can:
|
|     php artisan test --group=clic
|
| CLiC's data changes every day, so these tests check rules that must always
| hold, never exact counts. SP3's test database starts empty (RefreshDatabase),
| so every included row shows up as "new".
*/

// The session the tests preview. Change it when 262 is no longer open.
const CLIC_TEST_SESSION = '262';

beforeEach(function () {
    if (! ClicReader::isConfigured()) {
        $this->markTestSkipped('CLiC connection is not configured in .env.');
    }

    $this->seed(ProgrammeTypeSeeder::class);
});

it('previews every section in the spec order', function () {
    $report = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);

    expect(array_keys($report['sections']))->toBe([
        'faculty', 'programme', 'academic_session', 'course', 'course_programme', 'student', 'account', 'enrolment',
        'lecturer', 'lecturer_account', 'pool',
    ]);

    foreach ($report['sections'] as $section) {
        expect($section['new'] + $section['updated'] + $section['unchanged'])->toBeGreaterThanOrEqual(0)
            ->and($section['skipped'])->toBe(array_sum($section['skip_kinds']));
    }
})->group('clic');

it('only accepts programmes of an in-scope level, each with an SP3 programme type', function () {
    $programmes = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['programme'];

    expect($programmes['new'])->toBeGreaterThan(0);

    foreach ($programmes['changes'] as $change) {
        expect($change['fields']['level'])->toBeIn(config('evaluation.clic_levels'))
            ->and($change['fields']['type'])->toBeIn(['ASASI-FT', 'DD-FT', 'DD-PT']);
    }
})->group('clic');

it('reports postgraduate programmes as out of scope instead of dropping them silently', function () {
    $programmes = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['programme'];

    foreach ($programmes['skipped_rows'] as $row) {
        expect($row['kind'])->not->toBe('');
    }

    expect($programmes['skip_kinds'])->toHaveKey('Out-of-scope level');
})->group('clic');

it('gives the same report when run twice', function () {
    $first  = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);
    $second = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);

    expect($second)->toBe($first);
})->group('clic');

it('stores the report on the run when the job finishes', function () {
    $admin = User::factory()->admin()->create();
    $run   = ClicFetchRun::create([
        'session_code' => CLIC_TEST_SESSION,
        'status'       => ClicFetchRun::STATUS_QUEUED,
        'users_id'     => $admin->id,
    ]);

    // phpunit.xml uses the sync queue, so this runs inline.
    PreviewClicFetch::dispatch($run->id);

    $run->refresh();

    expect($run->status)->toBe(ClicFetchRun::STATUS_PREVIEWED)
        ->and(array_keys($run->report['sections']))->toEqualCanonicalizing(ClicFetchRun::SECTION_ORDER)
        ->and($run->finished_at)->not->toBeNull();
})->group('clic');

it('creates a session row only for programme types that have students', function () {
    $report   = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);
    $sessions = $report['sections']['academic_session'];

    // SP3 test database is empty, so every session row is new.
    expect($sessions['new'])->toBeGreaterThan(0);

    foreach ($sessions['changes'] as $row) {
        expect($row['key'])->toStartWith(CLIC_TEST_SESSION . ' / ')
            ->and((int) $row['fields']['students'])->toBeGreaterThan(0)
            ->and($row['fields']['academic_year'])->toMatch('/^\d{4}\/\d{4}$/')
            ->and($row['fields']['status'])->toStartWith('N');
    }
})->group('clic');

it('only includes students of an included programme, with an SP3 programme type', function () {
    $students = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['student'];

    expect($students['new'])->toBeGreaterThan(0);

    foreach ($students['changes'] as $row) {
        expect($row['fields']['type'])->toBeIn(['ASASI-FT', 'DD-FT', 'DD-PT']);
    }
})->group('clic');

it('counts every included student under exactly one session row', function () {
    $report   = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);
    $inRows   = array_sum(array_map(
        fn ($row) => (int) $row['fields']['students'],
        $report['sections']['academic_session']['changes'],
    ));
    $students = $report['sections']['student'];

    expect($inRows)->toBe($students['new'] + $students['updated'] + $students['unchanged']);
})->group('clic');

it('never gives two included students the same email', function () {
    $students = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['student'];

    $emails = array_filter(array_map(fn ($row) => $row['fields']['email'] ?? null, $students['changes']));

    expect(count($emails))->toBe(count(array_unique($emails)));
})->group('clic');

// ---------------------------------------------------------------------------
// Section 7 — enrolment
// ---------------------------------------------------------------------------

/** The first student this preview includes: [matric, programme type code]. */
function clicFirstIncludedStudent(): array
{
    $students = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['student'];
    $first    = collect($students['changes'])->firstWhere('action', 'new');

    expect($first)->not->toBeNull();

    return [$first['key'], $first['fields']['type']];
}

/**
 * Put an SP3 enrolment in this session for $matric in course ZZZ9999, which
 * CLiC does not have — i.e. a course the student "dropped".
 *
 * @return array{student: \App\Models\Student, course_id: int, session_id: int, faculty_id: int}
 */
function clicSeedDroppedCourse(string $matric, string $typeCode): array
{
    $typeId    = DB::table('programme_types')->where('code', $typeCode)->value('id');
    $facultyId = DB::table('faculty')->insertGetId(['faculty_code' => 'ZZ', 'faculty_name' => 'TEST FACULTY']);
    $programme = DB::table('programmes')->insertGetId([
        'programme_code' => 'ZZ01', 'programme_name' => 'TEST', 'level' => 'Diploma',
        'faculty_id' => $facultyId, 'programme_type_id' => $typeId,
    ]);
    $courseId  = DB::table('courses')->insertGetId(['course_code' => 'ZZZ9999', 'course_name' => 'NOT IN CLIC', 'credit_hours' => 3]);
    $sessionId = DB::table('academic_sessions')->insertGetId([
        'session_code' => CLIC_TEST_SESSION, 'academic_year' => '2026/2027', 'term' => 2,
        'programme_type_id' => $typeId, 'status' => 'N', 'evaluation_open' => 'N',
    ]);

    $student = qaStudent(['programme_id' => $programme], $matric);

    DB::table('subject_enrollment')->insert([
        'student_id' => $student->student_id, 'course_id' => $courseId, 'academic_sessions_id' => $sessionId,
    ]);

    return ['student' => $student, 'course_id' => $courseId, 'session_id' => $sessionId, 'faculty_id' => $facultyId];
}

it('puts every enrolment under the session row of the student programme type', function () {
    $enrolment = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['enrolment'];

    // SP3 test database is empty: everything is new, nothing to remove.
    expect($enrolment['new'])->toBeGreaterThan(0)
        ->and($enrolment['removed'])->toBe(0);

    foreach ($enrolment['changes'] as $row) {
        expect($row['fields']['session'])->toBeIn([
            CLIC_TEST_SESSION . ' / ASASI-FT', CLIC_TEST_SESSION . ' / DD-FT', CLIC_TEST_SESSION . ' / DD-PT',
        ]);
    }
})->group('clic');

it('removes a dropped course when the student has no choice and no evaluation for it', function () {
    [$matric, $type] = clicFirstIncludedStudent();
    clicSeedDroppedCourse($matric, $type);

    $enrolment = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['enrolment'];
    $removes   = collect($enrolment['changes'])->where('action', 'remove')->pluck('key')->all();

    expect($enrolment['removed'])->toBe(1)
        ->and($removes)->toBe(["{$matric} / ZZZ9999"]);
})->group('clic');

it('removes a dropped course together with its unused lecturer choices', function () {
    [$matric, $type] = clicFirstIncludedStudent();
    $seed = clicSeedDroppedCourse($matric, $type);

    $departmentId = DB::table('departments')->insertGetId([
        'faculty_id' => $seed['faculty_id'], 'code' => 'ZZD', 'name' => 'TEST DEPARTMENT',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $lecturer = qaLecturer(['faculty_id' => $seed['faculty_id'], 'department_id' => $departmentId], '99999');

    DB::table('student_lecturer_assignments')->insert([
        'student_id' => $seed['student']->student_id, 'lecturer_id' => $lecturer->lecturer_id,
        'course_id' => $seed['course_id'], 'academic_sessions_id' => $seed['session_id'],
    ]);

    $enrolment = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['enrolment'];
    $remove    = collect($enrolment['changes'])->firstWhere('action', 'remove');

    expect($enrolment['removed'])->toBe(1)
        ->and($remove['fields']['lecturer choices removed'])->toBe('1');
})->group('clic');

it('never removes enrolments of a student this fetch did not include', function () {
    // A matric CLiC will never return.
    clicSeedDroppedCourse('NOT-IN-CLIC-1', 'DD-FT');

    $enrolment = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['enrolment'];

    expect($enrolment['removed'])->toBe(0)
        ->and($enrolment['flag_kinds'])->toHaveKey('Student not in this fetch — enrolment kept');
})->group('clic');

// ---------------------------------------------------------------------------
// Apply reference data — end to end against live CLiC
// ---------------------------------------------------------------------------

it('applies reference data so a fresh preview has nothing left to change', function () {
    $admin = User::factory()->admin()->create();
    $run   = ClicFetchRun::create([
        'session_code' => CLIC_TEST_SESSION,
        'status'       => ClicFetchRun::STATUS_QUEUED,
        'users_id'     => $admin->id,
    ]);

    PreviewClicFetch::dispatch($run->id);
    $run->refresh();
    expect($run->canApplyReference())->toBeTrue();

    $run->update(['reference_status' => ClicFetchRun::APPLY_QUEUED]);
    ApplyClicReference::dispatch($run->id);
    $run->refresh();

    expect($run->reference_status)->toBe(ClicFetchRun::APPLY_DONE)
        ->and($run->referenceReady())->toBeTrue();

    $after = ClicPreview::fromConfig()->reference(CLIC_TEST_SESSION)['sections'];

    foreach (ClicFetchRun::REFERENCE_SECTIONS as $key) {
        expect($after[$key]['new'] + $after[$key]['updated'])->toBe(0, "{$key} still has changes after apply");
    }
})->group('clic');

// ---------------------------------------------------------------------------
// Apply students & enrolment — end to end against live CLiC
// ---------------------------------------------------------------------------

it('applies students and enrolment so a fresh preview has nothing left to add', function () {
    $admin = User::factory()->admin()->create();
    $run   = ClicFetchRun::create([
        'session_code' => CLIC_TEST_SESSION,
        'status'       => ClicFetchRun::STATUS_QUEUED,
        'users_id'     => $admin->id,
    ]);

    PreviewClicFetch::dispatch($run->id);

    $run->refresh()->update(['reference_status' => ClicFetchRun::APPLY_QUEUED]);
    ApplyClicReference::dispatch($run->id);

    $run->refresh();
    expect($run->canApplyEnrolment())->toBeTrue();

    $run->update(['enrolment_status' => ClicFetchRun::APPLY_QUEUED]);
    ApplyClicEnrolment::dispatch($run->id);
    $run->refresh();

    expect($run->enrolment_status)->toBe(ClicFetchRun::APPLY_DONE, (string) $run->enrolment_error)
        ->and($run->enrolment_result['students_added'])->toBeGreaterThan(0)
        ->and($run->enrolment_result['enrolments_added'])->toBeGreaterThan(0);

    // New students cannot have a password yet: first sign-in is by email code.
    expect(User::where('role', 'Student')->whereNotNull('password')->exists())->toBeFalse();

    $after = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections'];

    // On failure, list what is still "new", so it can be looked up in CLiC.
    $leftover = fn (string $section) => collect($after[$section]['changes'] ?? [])
        ->where('action', 'new')->pluck('key')->take(20)->implode(', ');

    expect($after['student']['new'])->toBe(0, 'students still new: ' . $leftover('student'))
        ->and($after['enrolment']['new'])->toBe(0, 'enrolments still new: ' . $leftover('enrolment'))
        ->and($after['enrolment']['removed'])->toBe(0)
        ->and($after['account']['updated'])->toBe(0)
        ->and($after['lecturer']['new'])->toBe(0)
        ->and($after['pool']['new'])->toBe(0);
})->group('clic');

// ---------------------------------------------------------------------------
// Sections 8 and 9 — lecturers and the pool
// ---------------------------------------------------------------------------

it('brings in teaching lecturers only, never JK co-curricular staff', function () {
    $lecturers = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION)['sections']['lecturer'];

    expect($lecturers['new'])->toBeGreaterThan(0);

    foreach ($lecturers['changes'] as $row) {
        expect($row['key'])->not->toStartWith('JK')
            ->and($row['key'])->not->toStartWith('0'); // stored without leading zeros
    }
})->group('clic');

it('puts only evaluated courses in the pool, under a session row that has students', function () {
    $report   = ClicPreview::fromConfig()->run(CLIC_TEST_SESSION);
    $pool     = $report['sections']['pool'];
    $sessions = collect($report['sections']['academic_session']['changes'])->pluck('key')->all();

    expect($pool['new'])->toBeGreaterThan(0);

    foreach ($pool['changes'] as $row) {
        [, $course] = explode(' / ', $row['key'], 2);

        expect($course)->not->toStartWith('J')
            ->and($row['fields']['session'])->toBeIn($sessions);
    }
})->group('clic');

it('never signs out a lecturer CLiC tags to teach in this session', function () {
    // Every SP3 lecturer starts active: anyone CLiC tags for the session must
    // be absent from the sign-out list, whatever their CLiC isActive says.
    $preview = ClicPreview::fromConfig();
    $preview->run(CLIC_TEST_SESSION);
    $plan = $preview->plan();

    $tagged = array_values(array_unique(array_column($plan['lecturer'], 'staff')));
    $signOut = array_column($plan['lecturer_deactivate'], 'staff');

    expect(array_intersect($tagged, $signOut))->toBe([]);
})->group('clic');
