{{--
    Performance level pill for a 0–60 score (DESIGN.md → Pills). Built on flux:badge (free).
    <x-band-pill :score="54.0" />   → "Cemerlang", green
    <x-band-pill :score="null" />   → grey "No respondent" (or :empty="…")
    Colour rule: EvaluationScoring::bandTone(); text: performanceBand().
--}}
@props([
    'score' => null,
    'empty' => 'No respondent',
])

@php
    $tone = $score === null ? null : \App\Support\EvaluationScoring::bandTone((float) $score);

    $color = match ($tone) {
        'success' => 'green',
        'warning' => 'amber',
        'danger'  => 'red',
        default   => 'zinc',
    };
@endphp

<flux:badge size="sm" rounded :color="$color" :attributes="$attributes">
    {{ $score === null ? $empty : \App\Support\EvaluationScoring::performanceBand((float) $score) }}
</flux:badge>
