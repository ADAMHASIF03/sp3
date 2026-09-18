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
        Schema::table('subject_enrollment', function (Blueprint $table) {
            $table->foreign(['student_id'], 'FK__student')->references(['student_id'])->on('student')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['academic_sessions_id'], 'FK_subject_enrollment_semester')->references(['academic_sessions_id'])->on('academic_sessions')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['course_id'], 'FK_subject_enrollment_subject')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subject_enrollment', function (Blueprint $table) {
            $table->dropForeign('FK__student');
            $table->dropForeign('FK_subject_enrollment_semester');
            $table->dropForeign('FK_subject_enrollment_subject');
        });
    }
};
