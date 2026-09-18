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
        Schema::create('lecturers', function (Blueprint $table) {
            $table->integer('lecturer_id', true);
            $table->string('staff_number', 100)->nullable();
            $table->integer('faculty_id')->nullable()->index();
            $table->unsignedBigInteger('department_id')->nullable()->index('lecturers_department_id_foreign');
            $table->enum('department_tagged_by', ['self', 'admin'])->nullable();
            $table->dateTime('department_tagged_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->integer('users_id')->nullable()->index('fk_lecturers_users');
            $table->boolean('can_view_faculty_reports')->default(false);

            $table->unique(['users_id'], 'uniq_lecturers_users_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecturers');
    }
};
