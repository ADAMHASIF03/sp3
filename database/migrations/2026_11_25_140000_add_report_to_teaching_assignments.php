<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Not my course" (audit F2, option B).
 *
 * teaching_assignments.reported_at / reported_by_user_id: a lecturer said they
 * do not teach this course (a course students added them to). Set and cleared
 * by the lecturer from their dashboard; cleared by the admin's "Keep". The
 * admin's "Remove" deletes the whole row instead. Never mass-assignable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->timestamp('reported_at')->nullable()->after('source');
            $table->unsignedBigInteger('reported_by_user_id')->nullable()->after('reported_at');
            $table->index('reported_at', 'idx_teaching_assignments_reported_at');
        });
    }

    public function down(): void
    {
        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->dropIndex('idx_teaching_assignments_reported_at');
            $table->dropColumn(['reported_at', 'reported_by_user_id']);
        });
    }
};
