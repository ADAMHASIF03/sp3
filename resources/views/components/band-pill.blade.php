{{--
    Performance level pill for a 0–60 score (DESIGN.md → Pills).
    <x-band-pill :score="54.0" />   → "Cemerlang" on success tint
    <x-band-pill :score="null" />   → grey "No respondent" (or :empty="…")
    Colour rule: EvaluationScoring::bandTone(); text: performanceBand().
--}}
@props([
    'score' => null,
    'empty' => 'No respondent',
])

@php
    $tone = $score === null ? null : \App\Support\EvaluationScoring::bandTone((float) $score);

    $classes = match ($tone) {
        'success' => 'bg-success-tint text-success',
        'warning' => 'bg-warning-tint text-warning',
        'danger'  => 'bg-danger-tint text-danger',
        default   => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300',
    };
@endphp

<span {{ $attributes->class("inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {$classes}") }}>
    {{ $score === null ? $empty : \App\Support\EvaluationScoring::performanceBand((float) $score) }}
</span>
