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
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('lecturer_id')->nullable()->index('fk__lecturers_teaching_assignment');
            $table->integer('course_id')->nullable()->index('fk__subject_teaching_assignment');
            $table->integer('academic_sessions_id')->nullable()->index('fk__semester_teaching_assignment');
            $table->unsignedBigInteger('department_id')->nullable()->index('idx_teaching_assignments_department');
            $table->timestamp('assigned_at')->nullable();

            $table->unique(['lecturer_id', 'course_id', 'academic_sessions_id'], 'unique_key_teaching_assigment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
    }
};
