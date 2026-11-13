<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Apply students & enrolment" (CLiC fetch, group 2).
 *
 *  - users.deactivated_at / deactivated_reason: a student CLiC no longer has
 *    as studying (QUIT, DEFERRED, GRADUATED…) cannot sign in. Set and cleared
 *    by the fetch; a NULL password would not do — the first-login code flow
 *    would simply let them in again.
 *  - student_lecturer_assignment_logs: audit of every lecturer choice added
 *    or removed (spec). The fetch writes "remove" rows, with users_id NULL,
 *    when a dropped course takes its unused choices with it.
 *  - clic_fetch_runs: tracking for the group 2 apply, like the reference one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->after('role');
            $table->string('deactivated_reason', 100)->nullable()->after('deactivated_at');
        });

        Schema::create('student_lecturer_assignment_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('student_id')->index();
            $table->integer('course_id');
            $table->integer('academic_sessions_id')->index();
            $table->integer('lecturer_id');
            $table->string('action', 10);            // add | remove
            $table->integer('users_id')->nullable();  // who; NULL = the CLiC fetch
            $table->string('reason', 100)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            // null (not applied) → queued → running → applied | failed
            $table->string('enrolment_status', 20)->nullable()->after('reference_applied_at');
            $table->json('enrolment_result')->nullable()->after('enrolment_status');
            $table->text('enrolment_error')->nullable()->after('enrolment_result');
            $table->timestamp('enrolment_applied_at')->nullable()->after('enrolment_error');
        });
    }

    public function down(): void
    {
        Schema::table('clic_fetch_runs', function (Blueprint $table) {
            $table->dropColumn(['enrolment_status', 'enrolment_result', 'enrolment_error', 'enrolment_applied_at']);
        });

        Schema::dropIfExists('student_lecturer_assignment_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['deactivated_at', 'deactivated_reason']);
        });
    }
};
