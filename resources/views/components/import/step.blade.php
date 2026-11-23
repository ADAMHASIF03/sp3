{{--
    One import step on Admin → Import Reference Data, as a Flux card.

    <x-import.step number="1" title="Faculty" columns="faculty_code, faculty_name" needs="step 1">
        <x-slot:description>Matched on faculty_code …</x-slot:description>
        … upload / errors / preview …
    </x-import.step>
--}}
@props([
    'number',
    'title',
    'columns' => null,
    'needs'   => null,
])

<flux:card {{ $attributes->class('space-y-5') }}>
  <div class="flex items-start gap-4">
    {{-- Step number in brand navy (same as the old screen). --}}
    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-800 text-sm font-semibold text-white dark:bg-brand-300 dark:text-brand-900">
      {{ $number }}
    </span>

    <div class="min-w-0 flex-1">
      <div class="flex flex-wrap items-center gap-2">
        <flux:heading size="lg">{{ $title }}</flux:heading>
        @if ($needs)
          <flux:badge size="sm" color="zinc">Needs {{ $needs }}</flux:badge>
        @endif
      </div>

      @isset($description)
        <flux:text class="mt-1">{{ $description }}</flux:text>
      @endisset

      @if ($columns)
        <flux:text class="mt-1 text-xs">
          Columns: <span class="font-mono text-zinc-700 dark:text-zinc-200">{{ $columns }}</span>
        </flux:text>
      @endif
    </div>
  </div>

  {{ $slot }}
</flux:card>
