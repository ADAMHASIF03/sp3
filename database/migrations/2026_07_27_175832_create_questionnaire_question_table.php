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
        Schema::create('questionnaire_question', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('questionnaires_id')->nullable()->index('fk_questionnaire_question_questionnaires');
            $table->integer('question_id')->nullable()->index('fk_questionnaire_question_question');
            $table->integer('order_no')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_question');
    }
};
