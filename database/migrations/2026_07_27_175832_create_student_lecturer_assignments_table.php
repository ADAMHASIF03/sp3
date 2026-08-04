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
        Schema::create('student_lecturer_assignments', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('student_id');
            $table->integer('lecturer_id')->index('fk_sla_lecturer');
            $table->integer('course_id')->index('fk_sla_course');
            $table->integer('academic_sessions_id')->index('fk_sla_session');

            $table->unique(['student_id', 'lecturer_id', 'course_id', 'academic_sessions_id'], 'uq_slc');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_lecturer_assignments');
    }
};
