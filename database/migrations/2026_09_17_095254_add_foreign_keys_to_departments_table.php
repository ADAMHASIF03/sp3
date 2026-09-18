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
        Schema::table('departments', function (Blueprint $table) {
            $table->foreign(['faculty_id'])->references(['faculty_id'])->on('faculty')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign(['head_lecturer_id'], 'fk_departments_head_lecturer')->references(['lecturer_id'])->on('lecturers')->onUpdate('cascade')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign('departments_faculty_id_foreign');
            $table->dropForeign('fk_departments_head_lecturer');
        });
    }
};
