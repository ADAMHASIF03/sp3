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
        Schema::table('student', function (Blueprint $table) {
            $table->foreign(['programme_id'], 'FK_student_programmes')->references(['programme_id'])->on('programmes')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['users_id'], 'FK_student_users')->references(['id'])->on('users')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student', function (Blueprint $table) {
            $table->dropForeign('FK_student_programmes');
            $table->dropForeign('FK_student_users');
        });
    }
};
