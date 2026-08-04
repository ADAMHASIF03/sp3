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
        Schema::table('questionnaires', function (Blueprint $table) {
            $table->foreign(['academic_sessions_id'], 'FK__semester')->references(['academic_sessions_id'])->on('academic_sessions')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['course_id'], 'FK__subject')->references(['course_id'])->on('courses')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaires', function (Blueprint $table) {
            $table->dropForeign('FK__semester');
            $table->dropForeign('FK__subject');
        });
    }
};
