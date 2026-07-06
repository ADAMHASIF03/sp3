<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void{
        Schema::create('lecturer_invitations', function (Blueprint $table) {
            $table->id(); // BIGINT unsigned AI (this is fine; it's a different table)
            $table->string('personal_email');
            $table->string('institutional_email')->nullable(); // optional but common
            $table->string('full_name');
            $table->string('staff_number')->unique();

            // MUST match faculty.faculty_id (INT signed)
            $table->integer('faculty_id');

            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamps();

            // FK -> faculty(faculty_id). Keep types identical (INT signed to INT signed).
            $table->foreign('faculty_id')
                  ->references('faculty_id')
                  ->on('faculty')
                  ->onDelete('cascade');

            // Optional: only keep this if you query by BOTH token and expires_at together.
            // $table->index(['token', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecturer_invitations');
    }
};
