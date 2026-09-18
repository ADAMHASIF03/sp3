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
        Schema::create('departments', function (Blueprint $table) {
            $table->bigIncrements('department_id');
            $table->integer('faculty_id');
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->integer('head_lecturer_id')->nullable()->unique('uniq_departments_head_lecturer');
            $table->timestamps();

            $table->unique(['faculty_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
