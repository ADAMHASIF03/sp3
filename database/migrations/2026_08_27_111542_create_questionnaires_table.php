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
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->integer('questionnaires_id', true);
            $table->integer('course_id')->nullable()->index('fk__subject');
            $table->integer('academic_sessions_id')->nullable()->index('fk__semester');
            $table->dateTime('created_at')->nullable();

            $table->unique(['course_id', 'academic_sessions_id'], 'uq_questionnaires_subject_semester');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaires');
    }
};
