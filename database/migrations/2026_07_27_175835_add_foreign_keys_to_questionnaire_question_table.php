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
        Schema::table('questionnaire_question', function (Blueprint $table) {
            $table->foreign(['question_id'], 'FK_questionnaire_question_question')->references(['question_id'])->on('question')->onUpdate('no action')->onDelete('no action');
            $table->foreign(['questionnaires_id'], 'FK_questionnaire_question_questionnaires')->references(['questionnaires_id'])->on('questionnaires')->onUpdate('no action')->onDelete('no action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaire_question', function (Blueprint $table) {
            $table->dropForeign('FK_questionnaire_question_question');
            $table->dropForeign('FK_questionnaire_question_questionnaires');
        });
    }
};
