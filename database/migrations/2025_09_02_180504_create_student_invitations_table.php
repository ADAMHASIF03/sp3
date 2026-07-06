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
          Schema::create('student_invitations', function (Blueprint $table) {
            $table->id(); // BIGINT unsigned AI (this is fine; it's a different table)
            $table->string('personal_email');
            $table->string('institutional_email')->nullable(); // optional but common
            $table->string('full_name');
            $table->string('matric_number')->unique();


            $table->integer('courses_id');

            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamps();


            $table->foreign('courses_id')
                  ->references('courses_id')
                  ->on('courses')
                  ->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_invitations');
    }
};
