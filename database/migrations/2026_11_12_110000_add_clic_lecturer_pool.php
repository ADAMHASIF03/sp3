<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLiC fetch sections 8 (lecturers) and 9 (lecturer pool) — spec "Schema".
 *
 *  - lecturers.faculty_set_by: who last set faculty_id (clic | admin).
 *    The fetch never overwrites an admin-set faculty. NULL = CSV import.
 *  - lecturers.faculty_flag: why CLiC disagrees (department in another
 *    faculty, admin-set differs), so the admin can see it.
 *  - teaching_assignments.source: clic | admin | student-accepted…
 *    NULL = rows from the CSV import.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecturers', function (Blueprint $table) {
            $table->enum('faculty_set_by', ['clic', 'admin'])->nullable()->after('faculty_id');
            $table->text('faculty_flag')->nullable()->after('faculty_set_by');
        });

        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->string('source', 20)->nullable()->after('assigned_at');
        });
    }

    public function down(): void
    {
        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        Schema::table('lecturers', function (Blueprint $table) {
            $table->dropColumn(['faculty_set_by', 'faculty_flag']);
        });
    }
};
