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
        Schema::create('courses', function (Blueprint $table) {
            $table->integer('course_id', true);
            $table->string('course_name', 200)->nullable();
            $table->tinyInteger('credit_hours')->nullable();
            $table->string('course_code', 100)->nullable()->unique('subject_code');
            $table->integer('programme_id')->nullable()->index('fk_courses_programmes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
