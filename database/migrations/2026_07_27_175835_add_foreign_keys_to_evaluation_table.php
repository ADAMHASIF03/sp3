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
        Schema::table('evaluation', function (Blueprint $table) {
            $table->foreign(['academic_sessions_id'], 'FK_')->references(['academic_sessions_id'])->on('academic_sessions')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['question_id'], 'FK__question_evaluation')->references(['question_id'])->on('question')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['student_id'], 'FK__student_evaluation')->references(['student_id'])->on('student')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['course_id'], 'FK__subject_evaluation')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['lecturer_id'], 'FK_evaluation_lecturers')->references(['lecturer_id'])->on('lecturers')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluation', function (Blueprint $table) {
            $table->dropForeign('FK_');
            $table->dropForeign('FK__question_evaluation');
            $table->dropForeign('FK__student_evaluation');
            $table->dropForeign('FK__subject_evaluation');
            $table->dropForeign('FK_evaluation_lecturers');
        });
    }
};
