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
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->integer('academic_sessions_id', true);
            $table->string('academic_year', 50)->nullable();
            $table->integer('term')->nullable();
            $table->string('session_code', 20)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->date('pdp_start_date')->nullable();
            $table->date('pdp_end_date')->nullable();
            $table->enum('status', ['Y', 'N'])->nullable();
            $table->char('evaluation_open', 1)->default('N');
            $table->timestamps();
            $table->integer('programme_type_id')->nullable()->index('fk_semester_programme_type');

            $table->unique(['session_code', 'programme_type_id'], 'academic_sessions_code_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_sessions');
    }
};
