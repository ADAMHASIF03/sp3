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
        Schema::create('subject_enrollment', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('student_id')->nullable()->index('fk__student');
            $table->integer('course_id')->nullable()->index('fk_subject_enrollment_subject');
            $table->integer('academic_sessions_id')->nullable()->index('fk_subject_enrollment_semester');

            $table->unique(['student_id', 'course_id', 'academic_sessions_id'], 'unique_subject_enrollment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subject_enrollment');
    }
};
