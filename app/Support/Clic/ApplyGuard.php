<?php

namespace App\Support\Clic;

use Illuminate\Support\Facades\DB;

/**
 * The brakes on "Apply students & enrolment" (agreed 12 Nov 2026).
 *
 * 1. You only ever delete what you saw. The preview stores the exact
 *    enrolment removals and sign-outs (students and lecturers) it listed
 *    ("approved"). The apply
 *    recomputes from CLiC but carries out only those; any NEW removal or
 *    sign-out that appeared in between waits for the next preview.
 *    Additions and updates are not held back — CLiC changes all the time
 *    during add/drop and applying a newer state of them is harmless.
 *
 * 2. Implausible numbers stop the apply. A half-loaded CLiC or a broken
 *    view looks exactly like a mass withdrawal, so when removals, sign-outs
 *    (students or lecturers) or the student count cross the limits in
 *    config/evaluation.php
 *    (clic_apply_limits), nothing is written unless an admin confirmed
 *    those exact warnings on the page. A future unattended (nightly) apply
 *    never confirms, so it stops and alerts instead.
 *
 * Pure apart from measure(), which reads SP3.
 */
final class ApplyGuard
{
    public const REMOVALS  = 'removals';
    public const SIGN_OUTS = 'sign_outs';
    public const STUDENTS  = 'students';
    public const LECTURER_SIGN_OUTS = 'lecturer_sign_outs';

    public function __construct(
        private readonly int $removalsPercent,
        private readonly int $removalsMin,
        private readonly int $signOutsPercent,
        private readonly int $signOutsMin,
        private readonly int $studentsMinPercent,
        private readonly int $studentsCheckFrom,
        private readonly int $lecturerSignOutsPercent = 5,
        private readonly int $lecturerSignOutsMin = 25,
    ) {
    }

    public static function fromConfig(): self
    {
        $c = (array) config('evaluation.clic_apply_limits', []);

        return new self(
            (int) ($c['enrolment_removals_percent'] ?? 5),
            (int) ($c['enrolment_removals_min'] ?? 50),
            (int) ($c['sign_outs_percent'] ?? 2),
            (int) ($c['sign_outs_min'] ?? 50),
            (int) ($c['students_min_percent'] ?? 90),
            (int) ($c['students_check_from'] ?? 50),
            (int) ($c['lecturer_sign_outs_percent'] ?? 5),
            (int) ($c['lecturer_sign_outs_min'] ?? 25),
        );
    }

    /**
     * What the preview stores on the run: the numbers, the warnings, and
     * the destructive rows the admin is shown.
     *
     * @param  array<string, list<array<string, mixed>>> $plan     ClicPreview::plan()
     * @param  array<string, array<string, mixed>>       $sections report sections
     * @return array{measures: array<string, int>, breaches: array<string, string>, approved: array{enrol_remove: list<string>, deactivate: list<string>}}
     */
    public function forPreview(string $sessionCode, array $plan, array $sections): array
    {
        $measures = self::measure($sessionCode, $plan, $sections);

        return [
            'measures' => $measures,
            'breaches' => $this->breaches($measures),
            'approved' => self::approved($plan),
        ];
    }

    /**
     * Keys of the enrolment removals and sign-outs in a plan.
     *
     * @param  array<string, list<array<string, mixed>>> $plan
     * @return array{enrol_remove: list<string>, deactivate: list<string>, lecturer_deactivate: list<string>}
     */
    public static function approved(array $plan): array
    {
        return [
            'enrol_remove'        => array_values(array_unique(array_map(self::removalKey(...), $plan['enrol_remove'] ?? []))),
            'deactivate'          => array_values(array_unique(array_map(fn (array $r) => (string) $r['matric'], $plan['deactivate'] ?? []))),
            'lecturer_deactivate' => array_values(array_unique(array_map(fn (array $r) => (string) $r['staff'], $plan['lecturer_deactivate'] ?? []))),
        ];
    }

    /**
     * The fresh plan, cut down to the removals and sign-outs the admin saw.
     *
     * @param  array<string, list<array<string, mixed>>>  $plan
     * A preview made before lecturer sign-outs existed has no
     * lecturer_deactivate list, so it signs out no lecturer.
     *
     * @param  array{enrol_remove?: list<string>, deactivate?: list<string>, lecturer_deactivate?: list<string>} $approved
     * @return array{0: array<string, list<array<string, mixed>>>, 1: array{enrol_remove: int, deactivate: int, lecturer_deactivate: int}}
     *         the plan to write, and how many rows were held back for the next preview
     */
    public static function restrict(array $plan, array $approved): array
    {
        $okRemove = array_fill_keys($approved['enrol_remove'] ?? [], true);
        $okSignOut = array_fill_keys(array_map('strval', $approved['deactivate'] ?? []), true);
        $okLecturer = array_fill_keys(array_map('strval', $approved['lecturer_deactivate'] ?? []), true);

        $removals = array_values(array_filter(
            $plan['enrol_remove'] ?? [],
            fn (array $r) => isset($okRemove[self::removalKey($r)]),
        ));

        $signOuts = array_values(array_filter(
            $plan['deactivate'] ?? [],
            fn (array $r) => isset($okSignOut[(string) $r['matric']]),
        ));

        $lecturerSignOuts = array_values(array_filter(
            $plan['lecturer_deactivate'] ?? [],
            fn (array $r) => isset($okLecturer[(string) $r['staff']]),
        ));

        $held = [
            'enrol_remove'        => count($plan['enrol_remove'] ?? []) - count($removals),
            'deactivate'          => count($plan['deactivate'] ?? []) - count($signOuts),
            'lecturer_deactivate' => count($plan['lecturer_deactivate'] ?? []) - count($lecturerSignOuts),
        ];

        $plan['enrol_remove']        = $removals;
        $plan['deactivate']          = $signOuts;
        $plan['lecturer_deactivate'] = $lecturerSignOuts;

        return [$plan, $held];
    }

    /**
     * The numbers the limits are checked against.
     *
     * @param  array<string, list<array<string, mixed>>> $plan
     * @param  array<string, array<string, mixed>>       $sections
     * @return array{removals: int, sign_outs: int, sp3_enrolments: int, sp3_session_students: int, sp3_active_students: int, clic_students: int, lecturer_sign_outs: int, sp3_active_lecturers: int}
     */
    public static function measure(string $sessionCode, array $plan, array $sections): array
    {
        $enrolments = DB::table('subject_enrollment as se')
            ->join('academic_sessions as a', 'a.academic_sessions_id', '=', 'se.academic_sessions_id')
            ->where('a.session_code', $sessionCode);

        $student = $sections['student'] ?? [];

        return [
            'removals'             => count($plan['enrol_remove'] ?? []),
            'sign_outs'            => count($plan['deactivate'] ?? []),
            'sp3_enrolments'       => (clone $enrolments)->count(),
            'sp3_session_students' => (clone $enrolments)->distinct()->count('se.student_id'),
            'sp3_active_students'  => DB::table('users')->where('role', 'Student')->whereNull('deactivated_at')->count(),
            // Every included student is exactly one of new / updated / unchanged.
            'clic_students'        => (int) ($student['new'] ?? 0) + (int) ($student['updated'] ?? 0) + (int) ($student['unchanged'] ?? 0),
            'lecturer_sign_outs'   => count($plan['lecturer_deactivate'] ?? []),
            'sp3_active_lecturers' => DB::table('users')->where('role', 'Lecturer')->whereNull('deactivated_at')->count(),
        ];
    }

    /**
     * Limits crossed, keyed by kind so a confirmation covers exactly the
     * kinds the admin saw.
     *
     * @param  array<string, int>    $m measure()
     * @return array<string, string> kind => message for the page
     */
    public function breaches(array $m): array
    {
        $out = [];

        $removalLimit = max($this->removalsMin, (int) ceil($m['sp3_enrolments'] * $this->removalsPercent / 100));

        if ($m['removals'] > $removalLimit) {
            $out[self::REMOVALS] = sprintf(
                '%s enrolments would be removed — more than the limit of %s (%d%% of the %s enrolments SP3 has for this session).',
                number_format($m['removals']), number_format($removalLimit), $this->removalsPercent, number_format($m['sp3_enrolments']),
            );
        }

        $signOutLimit = max($this->signOutsMin, (int) ceil($m['sp3_active_students'] * $this->signOutsPercent / 100));

        if ($m['sign_outs'] > $signOutLimit) {
            $out[self::SIGN_OUTS] = sprintf(
                '%s students would be signed out — more than the limit of %s (%d%% of the %s student accounts that can sign in).',
                number_format($m['sign_outs']), number_format($signOutLimit), $this->signOutsPercent, number_format($m['sp3_active_students']),
            );
        }

        $lecturerSignOuts = (int) ($m['lecturer_sign_outs'] ?? 0);
        $activeLecturers  = (int) ($m['sp3_active_lecturers'] ?? 0);
        $lecturerLimit    = max($this->lecturerSignOutsMin, (int) ceil($activeLecturers * $this->lecturerSignOutsPercent / 100));

        if ($lecturerSignOuts > $lecturerLimit) {
            $out[self::LECTURER_SIGN_OUTS] = sprintf(
                '%s lecturers would be signed out — more than the limit of %s (%d%% of the %s lecturer accounts that can sign in).',
                number_format($lecturerSignOuts), number_format($lecturerLimit), $this->lecturerSignOutsPercent, number_format($activeLecturers),
            );
        }

        // Skipped while SP3 has (almost) nothing for this session yet — the
        // first fetch of a new session would always "fail" it.
        if ($m['sp3_session_students'] >= $this->studentsCheckFrom
            && $m['clic_students'] * 100 < $m['sp3_session_students'] * $this->studentsMinPercent) {
            $out[self::STUDENTS] = sprintf(
                'CLiC has only %s students for this session, but SP3 already has %s enrolled (below %d%%). CLiC may be missing data.',
                number_format($m['clic_students']), number_format($m['sp3_session_students']), $this->studentsMinPercent,
            );
        }

        return $out;
    }

    /** @param array<string, mixed> $r an enrol_remove plan row */
    private static function removalKey(array $r): string
    {
        return "{$r['student_id']}|{$r['course_id']}|{$r['academic_sessions_id']}";
    }
}
