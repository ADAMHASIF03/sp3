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
        Schema::create('course_programme', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('course_id')->index('fk_course_programme_courses');
            $table->integer('programme_id')->index('fk_course_programme_programmes');

            $table->unique(['course_id', 'programme_id'], 'uq_course_programme');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_programme');
    }
};
