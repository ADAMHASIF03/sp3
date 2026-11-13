<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student lecturer selection (from session 262 on).
 *
 *  - academic_sessions.student_selection: this session uses student
 *    self-selection. Set by the CLiC fetch for every session it creates or
 *    updates. Older (CSV) sessions stay false and behave exactly as before.
 *  - student_lecturer_assignments.chosen_at / source: when the student
 *    picked, and how — 'pool' (the CLiC / admin suggestions) or 'search'
 *    ("my lecturer isn't listed"). Existing CSV rows stay NULL / NULL.
 *  - session_lecturers: who teaches in a session (CLiC course OR group tag).
 *    The "my lecturer isn't listed" search looks only here — never at every
 *    lecturer, never at office staff.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->boolean('student_selection')->default(false)->after('evaluation_open');
        });

        Schema::table('student_lecturer_assignments', function (Blueprint $table) {
            $table->timestamp('chosen_at')->nullable();
            $table->string('source', 20)->nullable();
        });

        Schema::create('session_lecturers', function (Blueprint $table) {
            $table->id();
            $table->string('session_code', 20);
            $table->integer('lecturer_id')->index();
            $table->timestamp('created_at')->nullable();

            $table->unique(['session_code', 'lecturer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_lecturers');

        Schema::table('student_lecturer_assignments', function (Blueprint $table) {
            $table->dropColumn(['chosen_at', 'source']);
        });

        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropColumn('student_selection');
        });
    }
};
