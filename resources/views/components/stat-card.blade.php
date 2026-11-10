{{--
    Stat card (DESIGN.md → Components → Stat card).

    <x-stat-card tone="warning" label="Courses below target">
        <x-slot:icon><flux:icon.exclamation-triangle variant="mini" class="size-4" /></x-slot:icon>
        3
        <x-slot:hint>Under 70% response</x-slot:hint>
        <x-slot:action>…optional button…</x-slot:action>
    </x-stat-card>

    tone: brand | success | warning | danger | muted — colours the icon tile and
    label by what the card reports. The default slot is the big number.
--}}
@props([
    'tone'  => 'brand',
    'label' => '',
])

@php
    $toneText = [
        'brand'   => 'text-brand-800 dark:text-brand-200',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger'  => 'text-danger',
        'muted'   => 'text-[var(--color-muted)]',
    ][$tone] ?? 'text-brand-800 dark:text-brand-200';

    $toneTile = [
        'brand'   => 'bg-brand-50 dark:bg-white/10',
        'success' => 'bg-success-tint',
        'warning' => 'bg-warning-tint',
        'danger'  => 'bg-danger-tint',
        'muted'   => 'bg-zinc-100 dark:bg-zinc-700',
    ][$tone] ?? 'bg-brand-50 dark:bg-white/10';
@endphp

<div {{ $attributes->class('flex flex-col rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white p-5 shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]') }}>
    <div class="flex items-center gap-2 text-sm font-medium {{ $toneText }}">
        @isset($icon)
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg {{ $toneTile }}">{{ $icon }}</span>
        @endisset
        {{ $label }}
    </div>

    <div class="mt-3 text-3xl font-semibold tabular-nums text-[var(--color-ink)]">{{ $slot }}</div>

    @isset($hint)
        <div {{ $hint->attributes->class('mt-1 text-xs text-[var(--color-muted)]') }}>{{ $hint }}</div>
    @endisset

    @isset($action)
        <div class="mt-auto pt-4">{{ $action }}</div>
    @endisset
</div>
