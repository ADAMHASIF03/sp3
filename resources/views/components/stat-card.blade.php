{{--
    Stat card (DESIGN.md → Components → Stat card). Built on flux:card (free).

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
        'brand'   => 'text-[var(--color-accent-content)]',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger'  => 'text-danger',
        'muted'   => 'text-zinc-500 dark:text-zinc-400',
    ][$tone] ?? 'text-[var(--color-accent-content)]';

    $toneTile = [
        'brand'   => 'bg-brand-50 dark:bg-white/10',
        'success' => 'bg-success-tint',
        'warning' => 'bg-warning-tint',
        'danger'  => 'bg-danger-tint',
        'muted'   => 'bg-zinc-100 dark:bg-white/10',
    ][$tone] ?? 'bg-brand-50 dark:bg-white/10';
@endphp

<flux:card :attributes="$attributes->class('flex flex-col')">
    <div class="flex items-center gap-2 text-sm font-medium {{ $toneText }}">
        @isset($icon)
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg {{ $toneTile }}">{{ $icon }}</span>
        @endisset
        {{ $label }}
    </div>

    <div class="mt-3 text-3xl font-semibold tabular-nums text-zinc-800 dark:text-white">{{ $slot }}</div>

    @isset($hint)
        <div {{ $hint->attributes->class('mt-1 text-xs text-zinc-500 dark:text-zinc-400') }}>{{ $hint }}</div>
    @endisset

    @isset($action)
        <div class="mt-auto pt-4">{{ $action }}</div>
    @endisset
</flux:card>
