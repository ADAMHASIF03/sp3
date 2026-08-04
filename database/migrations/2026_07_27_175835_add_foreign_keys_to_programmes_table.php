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
        Schema::table('programmes', function (Blueprint $table) {
            $table->foreign(['faculty_id'], 'FK_courses_faculty')->references(['faculty_id'])->on('faculty')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['programme_type_id'], 'FK_courses_programme_type')->references(['id'])->on('programme_types')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('programmes', function (Blueprint $table) {
            $table->dropForeign('FK_courses_faculty');
            $table->dropForeign('FK_courses_programme_type');
        });
    }
};
