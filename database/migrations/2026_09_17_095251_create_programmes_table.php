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
        Schema::create('programmes', function (Blueprint $table) {
            $table->integer('programme_id', true);
            $table->string('programme_name', 200)->nullable();
            $table->string('programme_code', 50)->nullable()->unique('courses_code');
            $table->integer('faculty_id')->nullable()->index('fk_courses_faculty');
            $table->integer('programme_type_id')->nullable()->index('fk_courses_programme_type');
            $table->string('level', 50)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('programmes');
    }
};
