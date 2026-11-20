<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One question may appear only once per questionnaire.
 *
 * Why: questions are seeded into a questionnaire the first time a student
 * opens it. Two students opening a new course at the same moment can both see
 * "no questions yet" and both seed, doubling every question. Only the database
 * can refuse the second insert.
 *
 * It does NOT limit how many questions a questionnaire has, or which ones, so a
 * different set for another level (e.g. Master's) still works.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Remove any duplicate rows first (keeps the lowest id), so the index
        // can always be created. Local and production were checked clean on
        // 20 Nov 2026; this stays as a safety net. Submitted evaluations store
        // question_id, not this table's id, so they are not affected.
        DB::statement('
            DELETE qq1 FROM questionnaire_question qq1
            JOIN questionnaire_question qq2
              ON qq1.questionnaires_id = qq2.questionnaires_id
             AND qq1.question_id       = qq2.question_id
             AND qq1.id > qq2.id
        ');

        Schema::table('questionnaire_question', function (Blueprint $table) {
            $table->unique(['questionnaires_id', 'question_id'], 'uq_questionnaire_question');
        });
    }

    public function down(): void
    {
        Schema::table('questionnaire_question', function (Blueprint $table) {
            $table->dropUnique('uq_questionnaire_question');
        });
    }
};
