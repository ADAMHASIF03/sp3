<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->foreign(['academic_sessions_id'], 'FK__semester_Teaching_assignment')->references(['academic_sessions_id'])->on('academic_sessions')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['course_id'], 'FK__subject_Teaching_assignment')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['department_id'], 'fk_teaching_assignments_department')->references(['department_id'])->on('departments')->onUpdate('cascade')->onDelete('set null');
            $table->foreign(['lecturer_id'], 'FK_teaching_assignments_lecturers')->references(['lecturer_id'])->on('lecturers')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teaching_assignments', function (Blueprint $table) {
            $table->dropForeign('FK__semester_Teaching_assignment');
            $table->dropForeign('FK__subject_Teaching_assignment');
            $table->dropForeign('fk_teaching_assignments_department');
            $table->dropForeign('FK_teaching_assignments_lecturers');
        });
    }
};
