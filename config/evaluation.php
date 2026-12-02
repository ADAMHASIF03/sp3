<?php

/*
| Rules for fetching from CLiC and for student lecturer selection.
| Every filter lives here — never as a value scattered through the code.
| See "SP3 — CLiC Data Fetch & Student Lecturer Selection (Spec)".
*/

return [

    // A student picks 1 to this many lecturers per course per session.
    'max_lecturers_per_course' => 4,

    // CLiC program_levels.name — EXACT match, so DIPLOMA does not match
    // DIPLOMA PASCASISWAZAH. Postgraduate (Master, PhD, Diploma
    // Pascasiswazah) is out of SP3's scope.
    'clic_levels' => ['IJAZAH', 'DIPLOMA', 'ASASI'],

    // CLiC level + sp_studymodes.code → SP3 programme_types.code.
    // Any other mode (e.g. 'ODL (PART TIME)') is excluded and listed in the
    // fetch report. ASASI has no PT plans today; if one appears it still maps
    // to ASASI-FT — change this if the university separates it.
    'programme_type_map' => [
        'ASASI'   => ['FT' => 'ASASI-FT', 'PT' => 'ASASI-FT'],
        'DIPLOMA' => ['FT' => 'DD-FT',    'PT' => 'DD-PT'],
        'IJAZAH'  => ['FT' => 'DD-FT',    'PT' => 'DD-PT'],
    ],

    // CLiC academic statuses (student_statuses, category 'academic') that mean
    // "still studying". Anyone else — SUSPENDED, QUIT, DEFERRED, NOT REGISTERED,
    // TERMINATED, DECEASED, COMPLETED, GRADUATED, SENATE APPROVED — is not
    // enrolled and cannot sign in; they are switched back on automatically
    // when CLiC has them in one of these again.
    'clic_active_statuses' => ['REGISTERED', 'CHANGE PROGRAM'],

    // e-Campus CSV import (Admin → Import, week 11): when the student file has
    // a `status` column, only rows with one of these statuses are imported;
    // the rest are listed as skipped. Nobody is ever signed out by the CSV.
    // Match these to the words the e-Campus export actually uses.
    'ecampus_active_statuses' => ['AKTIF', 'ACTIVE', 'REGISTERED', 'BERDAFTAR'],

    // CLiC faculty codes never brought into SP3. NA = "NOT AVAILABLE", a
    // CLiC placeholder, not a real unit. Listed in the fetch report as skipped.
    'clic_faculty_exclude' => ['NA'],

    // CLiC staff numbers starting with these are never brought in, even if
    // tagged to a student group. JK = co-curricular (kokurikulum) instructors,
    // who teach only J courses, which SP3 does not evaluate.
    'clic_staff_exclude_prefixes' => ['JK'],

    // Used only to break ties when a lecturer has 2+ faculties in CLiC's
    // user_faculties (e.g. an academic faculty plus PA or BHEP).
    'academic_faculty_codes' => ['S1', 'S2', 'S3', 'S4', 'S5', 'S7', 'S10', 'S11'],

    // Safety limits on "Apply students & enrolment" (App\Support\Clic\ApplyGuard).
    // Crossing one stops the apply unless an admin confirms on the page; a
    // half-loaded CLiC looks exactly like a mass withdrawal. Starting values —
    // tune them after a few weeks of real runs.
    'clic_apply_limits' => [
        // Removals allowed: the larger of min and percent of this session's SP3 enrolments.
        'enrolment_removals_percent' => 5,
        'enrolment_removals_min'     => 50,
        // Sign-outs allowed: the larger of min and percent of students who can sign in.
        'sign_outs_percent' => 2,
        'sign_outs_min'     => 50,
        // Lecturer sign-outs (CLiC isActive = N) allowed: the larger of min and
        // percent of lecturers who can sign in. Minimums agreed 2 Dec 2026.
        'lecturer_sign_outs_percent' => 5,
        'lecturer_sign_outs_min'     => 25,
        // CLiC must have at least this % of the students SP3 already has enrolled in
        // the session — checked only once SP3 has students_check_from of them.
        'students_min_percent' => 90,
        'students_check_from'  => 50,
    ],

    // How long "Fetch from CLiC" runs are kept (pruned daily by model:prune).
    // Applied runs are the record of what was written into SP3 and when.
    'clic_run_retention_days' => [
        'unapplied' => 30,
        'applied'   => 730,
    ],

];
