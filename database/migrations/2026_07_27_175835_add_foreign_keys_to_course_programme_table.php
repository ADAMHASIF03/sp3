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
        Schema::table('course_programme', function (Blueprint $table) {
            $table->foreign(['course_id'], 'FK_course_programme_courses')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['programme_id'], 'FK_course_programme_programmes')->references(['programme_id'])->on('programmes')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_programme', function (Blueprint $table) {
            $table->dropForeign('FK_course_programme_courses');
            $table->dropForeign('FK_course_programme_programmes');
        });
    }
};
