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
        Schema::create('evaluation', function (Blueprint $table) {
            $table->integer('evaluation_id', true);
            $table->integer('student_id')->nullable()->index('fk__student_evaluation');
            $table->integer('question_id')->nullable()->index('fk__question_evaluation');
            $table->integer('course_id')->nullable()->index('fk__subject_evaluation');
            $table->integer('lecturer_id')->nullable()->index('fk_lecturer_evalution');
            $table->integer('academic_sessions_id')->nullable()->index('fk_');
            $table->integer('score')->nullable();
            $table->timestamp('evaluated_at', 5)->nullable();

            $table->unique(['student_id', 'question_id', 'course_id', 'lecturer_id', 'academic_sessions_id'], 'unique_student_question_subject_lecturer_semester');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluation');
    }
};
