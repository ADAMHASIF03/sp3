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
        Schema::table('student_lecturer_assignments', function (Blueprint $table) {
            $table->foreign(['course_id'], 'FK_sla_course')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['lecturer_id'], 'FK_sla_lecturer')->references(['lecturer_id'])->on('lecturers')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['academic_sessions_id'], 'FK_sla_session')->references(['academic_sessions_id'])->on('academic_sessions')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['student_id'], 'FK_sla_student')->references(['student_id'])->on('student')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_lecturer_assignments', function (Blueprint $table) {
            $table->dropForeign('FK_sla_course');
            $table->dropForeign('FK_sla_lecturer');
            $table->dropForeign('FK_sla_session');
            $table->dropForeign('FK_sla_student');
        });
    }
};
