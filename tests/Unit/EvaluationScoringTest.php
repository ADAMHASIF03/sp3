<?php

use App\Support\EvaluationScoring;

/*
|--------------------------------------------------------------------------
| normalize() — raw 1–5 average onto the 0–60 scale
|--------------------------------------------------------------------------
*/

it('converts a raw average onto the 0-60 scale', function () {
    expect(EvaluationScoring::normalize(5.0))->toBe(60.0)
        ->and(EvaluationScoring::normalize(4.0))->toBe(48.0)
        ->and(EvaluationScoring::normalize(3.0))->toBe(36.0)
        ->and(EvaluationScoring::normalize(1.0))->toBe(12.0)
        ->and(EvaluationScoring::normalize(0.0))->toBe(0.0);
});

it('rounds the normalized score to two decimals', function () {
    // 4.37 / 5 * 60 = 52.44
    expect(EvaluationScoring::normalize(4.37))->toBe(52.44);
});

/*
|--------------------------------------------------------------------------
| performanceBand() — 0–60 score into a band
|--------------------------------------------------------------------------
*/

it('maps a normalized score to the right band', function (float $score, string $expected) {
    expect(EvaluationScoring::performanceBand($score))->toBe($expected);
})->with([
    'top of scale'      => [60.0, 'Cemerlang'],
    'cemerlang floor'   => [49.0, 'Cemerlang'],
    'amat baik ceiling' => [48.0, 'Amat Baik'],
    'amat baik floor'   => [37.0, 'Amat Baik'],
    'baik ceiling'      => [36.0, 'Baik'],
    'baik floor'        => [25.0, 'Baik'],
    'sederhana ceiling' => [24.0, 'Sederhana'],
    'sederhana floor'   => [13.0, 'Sederhana'],
    'below standard'    => [12.0, 'Tidak Memenuhi Piawaian yang Ditetapkan'],
    'zero'              => [0.0,  'Tidak Memenuhi Piawaian yang Ditetapkan'],
]);

it('rounds before banding, so .5 tips into the higher band', function () {
    expect(EvaluationScoring::performanceBand(48.5))->toBe('Cemerlang')
        ->and(EvaluationScoring::performanceBand(48.49))->toBe('Amat Baik');
});

/*
|--------------------------------------------------------------------------
| The full pipeline — what a lecturer actually gets
|--------------------------------------------------------------------------
*/

it('gives a lecturer averaging exactly 4.0 a band of Amat Baik', function () {
    $band = EvaluationScoring::performanceBand(
        EvaluationScoring::normalize(4.0)
    );

    expect($band)->toBe('Amat Baik');
});

it('requires a raw average above 4.04 to reach Cemerlang', function () {
    $justUnder = EvaluationScoring::performanceBand(EvaluationScoring::normalize(4.04));
    $justOver  = EvaluationScoring::performanceBand(EvaluationScoring::normalize(4.05));

    expect($justUnder)->toBe('Amat Baik')
        ->and($justOver)->toBe('Cemerlang');
});

/*
|--------------------------------------------------------------------------
| sectionFor() — order_no to section name
|--------------------------------------------------------------------------
*/

it('maps a question order_no to its section', function (int $orderNo, ?string $expected) {
    expect(EvaluationScoring::sectionFor($orderNo))->toBe($expected);
})->with([
    [1,  'PENILAIAN KURSUS / COURSE EVALUATION'],
    [2,  'PENILAIAN KURSUS / COURSE EVALUATION'],
    [3,  'PENILAIAN PENGAJARAN / TEACHING EVALUATION'],
    [10, 'PENILAIAN PENGAJARAN / TEACHING EVALUATION'],
    [11, 'PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS'],
    [12, 'PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS'],
]);

it('returns null for an order_no outside every section', function () {
    expect(EvaluationScoring::sectionFor(0))->toBeNull()
        ->and(EvaluationScoring::sectionFor(13))->toBeNull()
        ->and(EvaluationScoring::sectionFor(-1))->toBeNull();
});

/*
|--------------------------------------------------------------------------
| bandTone() — colour role for a /60 score (same cut-offs as the bands)
|--------------------------------------------------------------------------
*/

it('maps a score to its colour role', function (float $score, string $tone) {
    expect(EvaluationScoring::bandTone($score))->toBe($tone);
})->with([
    [60.0,  'success'],
    [37.0,  'success'], // Amat Baik starts here
    [36.4,  'warning'], // rounds to 36 → Baik
    [36.5,  'success'], // rounds to 37, same as performanceBand()
    [25.0,  'warning'],
    [24.49, 'danger'],
    [0.0,   'danger'],
]);

it('agrees with performanceBand() on every whole score', function () {
    foreach (range(0, 60) as $score) {
        $band     = EvaluationScoring::performanceBand($score);
        $expected = in_array($band, ['Cemerlang', 'Amat Baik'], true) ? 'success'
            : ($band === 'Baik' ? 'warning' : 'danger');

        expect(EvaluationScoring::bandTone($score))->toBe($expected, "score {$score}");
    }
});
