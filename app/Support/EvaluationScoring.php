<?php

namespace App\Support;

class EvaluationScoring
{
    /** Max score per answer (1–5 Likert). */
    public const MAX_PER_ANSWER = 5;

    /** Normalized performance scale ceiling. */
    public const PERFORMANCE_SCALE = 60;

    /** Question sections keyed by name, with inclusive order_no ranges. */
    public const SECTIONS = [
        'PENILAIAN KURSUS / COURSE EVALUATION'                   => ['start' => 1,  'end' => 2],
        'PENILAIAN PENGAJARAN / TEACHING EVALUATION'             => ['start' => 3,  'end' => 10],
        'PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS' => ['start' => 11, 'end' => 12],
    ];


    /** 0–60 normalized score → performance band. */
    public static function performanceBand(float $normalized): string
    {
        $score = (int) round($normalized);

        return match (true) {
            $score >= 49 => 'Cemerlang',
            $score >= 37 => 'Amat Baik',
            $score >= 25 => 'Baik',
            $score >= 13 => 'Sederhana',
            default      => 'Tidak Memenuhi Piawaian yang Ditetapkan',
        };
    }

    /** Raw 1–5 average → 0–60 scale. */
    public static function normalize(float $rawAverage): float
    {
        return round(($rawAverage / self::MAX_PER_ANSWER) * self::PERFORMANCE_SCALE, 2);
    }

    /** Which section a question belongs to, by order_no. Null if unmapped. */
    public static function sectionFor(int $orderNo): ?string
    {
        foreach (self::SECTIONS as $name => $range) {
            if ($orderNo >= $range['start'] && $orderNo <= $range['end']) {
                return $name;
            }
        }

        return null;
    }
}
