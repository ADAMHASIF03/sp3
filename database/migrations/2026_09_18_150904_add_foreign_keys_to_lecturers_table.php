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
        Schema::table('lecturers', function (Blueprint $table) {
            $table->foreign(['faculty_id'], 'FK_lecturers_faculty')->references(['faculty_id'])->on('faculty')->onUpdate('cascade')->onDelete('set null');
            $table->foreign(['users_id'], 'FK_lecturers_users')->references(['id'])->on('users')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['department_id'])->references(['department_id'])->on('departments')->onUpdate('cascade')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lecturers', function (Blueprint $table) {
            $table->dropForeign('FK_lecturers_faculty');
            $table->dropForeign('FK_lecturers_users');
            $table->dropForeign('lecturers_department_id_foreign');
        });
    }
};
