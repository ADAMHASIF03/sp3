<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Models\AcademicSession;
use App\Models\Lecturer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| WHITE BOX — rules that live inside the models
|--------------------------------------------------------------------------
*/

/* ---------- AcademicSession::isEvaluationOpen() — both operands of the && ---------- */

it('is open only when the session is current AND evaluation is switched on', function (?string $status, ?string $open, bool $expected) {
    $session = new AcademicSession(['status' => $status, 'evaluation_open' => $open]);

    expect($session->isEvaluationOpen())->toBe($expected);
})->with([
    'Y / Y' => ['Y', 'Y', true],
    'Y / N' => ['Y', 'N', false],
    'N / Y' => ['N', 'Y', false],
    'N / N' => ['N', 'N', false],
    'Y / null' => ['Y', null, false],
    'null / Y' => [null, 'Y', false],
    'lower case' => ['y', 'y', false],   // strict comparison: the column holds capital Y/N
]);

it('the evaluationOpen scope agrees with isEvaluationOpen() for every combination', function () {
    $world = qaWorld(['session_code' => '9001', 'status' => 'N', 'evaluation_open' => 'N']);

    foreach ([['Y', 'Y'], ['Y', 'N'], ['N', 'Y']] as $i => [$status, $open]) {
        DB::table('academic_sessions')->insert([
            'session_code' => "90{$i}9", 'academic_year' => '2026/2027', 'term' => 1,
            'programme_type_id' => $world['type_id'], 'status' => $status, 'evaluation_open' => $open,
        ]);
    }

    $viaScope = AcademicSession::evaluationOpen()->pluck('academic_sessions_id')->all();
    $viaMethod = AcademicSession::all()->filter->isEvaluationOpen()->pluck('academic_sessions_id')->all();

    expect($viaScope)->toHaveCount(1)->and($viaScope)->toEqualCanonicalizing($viaMethod);
});

/* ---------- AcademicSession::currentFor() / currentIds() — each early return ---------- */

it('currentFor() gives null for a missing or zero programme type without querying', function (?int $type) {
    qaWorld();

    DB::enableQueryLog();
    expect(AcademicSession::currentFor($type))->toBeNull()
        ->and(DB::getQueryLog())->toBeEmpty();
})->with([null, 0]);

it('currentFor() finds the active session of that programme type only', function () {
    $world = qaWorld();
    $otherType = DB::table('programme_types')->insertGetId(['name' => 'DEGREE', 'code' => 'DG', 'upstream_code' => 2]);

    expect(AcademicSession::currentFor($world['type_id'])->academic_sessions_id)->toBe($world['session_id'])
        ->and(AcademicSession::currentFor($otherType))->toBeNull();
});

it('currentIds() lists only sessions whose status is Y', function () {
    $world = qaWorld();
    $closed = DB::table('academic_sessions')->insertGetId([
        'session_code' => '1261', 'academic_year' => '2025/2026', 'term' => 2,
        'programme_type_id' => $world['type_id'], 'status' => 'N', 'evaluation_open' => 'N',
    ]);

    expect(AcademicSession::currentIds()->all())->toBe([$world['session_id']])
        ->and(AcademicSession::currentIds()->contains($closed))->toBeFalse();
});

/* ---------- Lecturer::setStaffNumberAttribute() — null branch and normalising branch ---------- */

it('stores a staff number in its normalised form', function (string $typed, string $stored) {
    $world = qaWorld();
    $user = qaUser('Lecturer');

    $lecturer = Lecturer::create(['staff_number' => $typed, 'users_id' => $user->id, 'faculty_id' => $world['faculty_id']]);

    expect($lecturer->fresh()->staff_number)->toBe($stored);
})->with([
    'leading zeros' => ['0132', '132'],
    'spaces' => [' 0700 ', '700'],
    'letters kept' => ['s0132', 'S0132'],
    'all zeros' => ['0000', '0'],
]);

it('accepts a null staff number by leaving it null', function () {
    $lecturer = new Lecturer;
    $lecturer->staff_number = null;

    expect($lecturer->getAttributes()['staff_number'])->toBeNull();
});

/* ---------- User::email() mutator and the role helpers ---------- */

it('stores an email trimmed and lower-case, and a blank email as NULL', function (?string $typed, ?string $stored) {
    $user = User::create(['name' => 'X '.uniqid(), 'email' => $typed, 'password' => null]);

    expect($user->fresh()->email)->toBe($stored);
})->with([
    'mixed case + spaces' => ['  Firdaus.H@UIS.edu.my ', 'firdaus.h@uis.edu.my'],
    'empty string' => ['', null],
    'only spaces' => ['   ', null],
    'null' => [null, null],
]);

it('keeps role out of mass assignment', function () {
    $user = User::create(['name' => 'Sneaky', 'email' => 's@uis.edu.my', 'password' => null, 'role' => 'Admin']);

    expect($user->fresh()->role)->not->toBe('Admin');
});

it('has one true role helper per role and false for the rest', function (string $role) {
    $user = qaUser($role);

    expect([$user->isAdmin(), $user->isLecturer(), $user->isStudent()])
        ->toBe([$role === 'Admin', $role === 'Lecturer', $role === 'Student']);
})->with(['Admin', 'Lecturer', 'Student']);

it('isActivated() is false without a password and true with one', function () {
    expect(qaUser('Student', password: '')->isActivated())->toBeFalse()
        ->and(qaUser('Student')->isActivated())->toBeTrue();
});

it('builds initials from at most the first two words', function (string $name, string $initials) {
    expect((new User(['name' => $name]))->initials())->toBe($initials);
})->with([
    'two words' => ['Muhd Firdaus', 'MF'],
    'three words' => ['Muhd Firdaus Hermansyah', 'MF'],
    'one word' => ['Firdaus', 'F'],
]);

it('the faculty-report and department-head helpers are false for anyone who is not a lecturer', function () {
    $admin = qaUser('Admin');

    expect($admin->isFacultyReportViewer())->toBeFalse()
        ->and($admin->isDepartmentHead())->toBeFalse();
});

it('isFacultyReportViewer() follows the lecturer flag', function () {
    $world = qaWorld();
    $lecturer = qaLecturer($world);

    expect($lecturer->user->isFacultyReportViewer())->toBeFalse();

    $lecturer->update(['can_view_faculty_reports' => true]);

    expect($lecturer->user->fresh()->isFacultyReportViewer())->toBeTrue();
});
