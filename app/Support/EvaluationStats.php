<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EvaluationStats
{
    /** Headline numbers for one lecturer / course / session. */
    public static function overall(int $lecturerId, int $courseId, int $sessionId): array
    {
        $agg = DB::table('evaluation')
            ->where('lecturer_id', $lecturerId)
            ->where('course_id', $courseId)
            ->where('academic_sessions_id', $sessionId)
            ->selectRaw('COALESCE(SUM(score), 0) as total_score')
            ->selectRaw('COUNT(*) as total_responses')
            ->selectRaw('COUNT(DISTINCT student_id) as total_students')
            ->first();

        $totalResponses = (int) $agg->total_responses;
        $rawAverage = $totalResponses > 0
            ? (float) $agg->total_score / $totalResponses
            : 0.0;

        // Students THIS lecturer taught — not everyone in the course.
        $expected = DB::table('student_lecturer_assignments')
            ->where('lecturer_id', $lecturerId)
            ->where('course_id', $courseId)
            ->where('academic_sessions_id', $sessionId)
            ->distinct()
            ->count('student_id');

        return [
            'total_students'    => (int) $agg->total_students,
            'total_responses'   => $totalResponses,
            'overall_average'   => $rawAverage,
            'total_score'       => EvaluationScoring::normalize($rawAverage),
            'enrolled_students' => $expected,
        ];
    }

    /** Per-question averages, ordered by order_no. */
    public static function perQuestion(int $lecturerId, int $courseId, int $sessionId): Collection
    {
        return DB::table('evaluation as e')
            ->join('question as q', 'e.question_id', '=', 'q.question_id')
            ->where('e.lecturer_id', $lecturerId)
            ->where('e.course_id', $courseId)
            ->where('e.academic_sessions_id', $sessionId)
            ->select('q.question_id', 'q.question_text', 'q.order_no')
            ->selectRaw('AVG(e.score) as avg_score')
            ->selectRaw('COUNT(*) as total_responses')
            ->selectRaw('MIN(e.score) as min_score')
            ->selectRaw('MAX(e.score) as max_score')
            ->selectRaw('STDDEV(e.score) as std_deviation')
            ->groupBy('q.question_id', 'q.question_text', 'q.order_no')
            ->orderBy('q.order_no')
            ->get();
    }

    /** Group per-question rows into Bahagian sections, plus chart bars. */
    public static function sections(Collection $perQuestion): array
    {
        $sectionRows = [];
        $chartBars   = [];

        foreach (EvaluationScoring::SECTIONS as $label => $range) {
            $questions = $perQuestion
                ->filter(fn ($q) => $q->order_no >= $range['start'] && $q->order_no <= $range['end'])
                ->values();

            if ($questions->isEmpty()) {
                continue;
            }

            $rows = [];

            foreach ($questions as $i => $q) {
                $text = trim(explode("\n", $q->question_text)[0]);
                $text = preg_replace('/^\d+\.\s*/', '', $text);

                $rows[]      = ['text' => $text, 'avg' => (float) $q->avg_score];
                $chartBars[] = ['label' => $i + 1, 'avg' => (float) $q->avg_score];
            }

            $sectionRows[] = ['label' => $label, 'questions' => $rows];
        }

        return ['sectionRows' => $sectionRows, 'chartBars' => $chartBars];
    }
}
