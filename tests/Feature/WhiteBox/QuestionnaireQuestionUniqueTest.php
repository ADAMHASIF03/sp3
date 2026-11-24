<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__ . '/../../Support/Fixtures.php';

/*
 | questionnaire_question: one question at most once per questionnaire
 | (uq_questionnaire_question). Guards the race where two students open a new
 | course's form at the same moment and both seed its questions.
 */

beforeEach(function () {
    $this->world = qaWorld();

    $this->questionId = 9901;
    DB::table('question')->insert(['question_id' => $this->questionId, 'question_text' => 'Test question', 'order_no' => 1]);

    $this->questionnaireId = DB::table('questionnaires')->insertGetId([
        'course_id' => $this->world['course_id'], 'academic_sessions_id' => $this->world['session_id'], 'created_at' => now(),
    ]);

    DB::table('questionnaire_question')->insert([
        'questionnaires_id' => $this->questionnaireId, 'question_id' => $this->questionId, 'order_no' => 1,
    ]);
});

it('refuses the same question twice in one questionnaire', function () {
    expect(fn () => DB::table('questionnaire_question')->insert([
        'questionnaires_id' => $this->questionnaireId, 'question_id' => $this->questionId, 'order_no' => 2,
    ]))->toThrow(QueryException::class);
});

it('still allows the same question in another questionnaire', function () {
    $otherCourseId = DB::table('courses')->insertGetId(['course_code' => 'UQT999', 'course_name' => 'Unique Index Test']);

    $otherQuestionnaireId = DB::table('questionnaires')->insertGetId([
        'course_id' => $otherCourseId, 'academic_sessions_id' => $this->world['session_id'], 'created_at' => now(),
    ]);

    DB::table('questionnaire_question')->insert([
        'questionnaires_id' => $otherQuestionnaireId, 'question_id' => $this->questionId, 'order_no' => 1,
    ]);

    expect(DB::table('questionnaire_question')->where('question_id', $this->questionId)->count())->toBe(2);
});
