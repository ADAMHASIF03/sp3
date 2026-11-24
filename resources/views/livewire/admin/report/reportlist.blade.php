@php
  $avg  = $summary['average'];
  $tone = match (true) {
      $avg === null      => 'muted',
      round($avg) >= 37  => 'success',
      round($avg) >= 25  => 'warning',
      default            => 'danger',
  };
  $canExportList = $sessionId !== null && $facultyId !== null;
@endphp

<div>
  <div class="mx-auto max-w-[85rem] space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Reports. Flux free components + PowerGrid only. --}}
    <div>
      <flux:heading size="xl" level="1" class="font-serif">Reports</flux:heading>
      <flux:text class="mt-1">
        Evaluation results for every lecturer and course. Choose a session, then narrow by faculty or department.
      </flux:text>
    </div>

    @include('partials.report-export-status')

    {{-- ===================================================== Scope + export --}}
    {{-- The session / faculty / department drive the cards, the table and the
         faculty PDF. The table's own search and filter only narrow what is on screen. --}}
    <flux:card>
      <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
        <div class="grid flex-1 gap-4 sm:grid-cols-2 lg:grid-cols-[2fr_1.5fr_1.5fr]">
          {{-- .live: the scope applies as soon as it is picked (cards, table and export follow it). --}}
          <flux:select wire:model.live="academicSessionFilter" label="Academic session">
            <flux:select.option value="">All sessions</flux:select.option>
            @foreach ($sessions as $s)
              <flux:select.option value="{{ $s->academic_sessions_id }}">
                {{ $s->status === 'Y' ? '● Active · ' : '' }}Semester {{ $s->term }} · {{ $s->academic_year }} · {{ $s->programmeType->name ?? 'No type' }} ({{ $s->session_code }})
              </flux:select.option>
            @endforeach
          </flux:select>

          {{-- .live: same as above. --}}
          <flux:select wire:model.live="facultyFilter" label="Faculty">
            <flux:select.option value="">All faculties</flux:select.option>
            @foreach ($faculties as $f)
              <flux:select.option value="{{ $f->faculty_id }}">{{ $f->faculty_name }}</flux:select.option>
            @endforeach
          </flux:select>

          {{-- .live: same as above. Empty until a faculty is chosen. --}}
          <flux:select wire:model.live="departmentFilter" label="Department" :disabled="$facultyId === null">
            <flux:select.option value="">{{ $facultyId === null ? 'Choose a faculty first' : 'All departments' }}</flux:select.option>
            @foreach ($departments as $d)
              <flux:select.option value="{{ $d->department_id }}">{{ $d->name }}</flux:select.option>
            @endforeach
          </flux:select>
        </div>

        <div class="flex shrink-0 gap-2">
          @if ($facultyId !== null)
            <flux:button variant="ghost" icon="x-mark" wire:click="clearFilters">Clear</flux:button>
          @endif

          {{-- The official faculty report (formatted, queued). The table's own
               export button gives the raw rows as Excel / CSV. --}}
          <flux:button
            variant="primary"
            icon="arrow-down-tray"
            wire:click="exportListToPdf"
            :disabled="$exportStatus === 'queued' || ! $canExportList"
          >
            {{ $exportStatus === 'queued' ? 'Generating…' : 'Faculty report (PDF)' }}
          </flux:button>
        </div>
      </div>

      @unless ($canExportList)
        <flux:text class="mt-3 text-xs">Choose a session and a faculty to export the faculty report.</flux:text>
      @endunless
    </flux:card>

    {{-- ===================================================== Summary --}}
    <div class="grid gap-4 sm:grid-cols-3">
      <x-stat-card :tone="$tone" label="Average">
        <x-slot:icon><flux:icon.chart-bar variant="mini" class="size-4" /></x-slot:icon>
        @if ($avg === null)
          —
        @else
          {{ number_format($avg, 2) }}<span class="text-base font-normal text-zinc-500 dark:text-zinc-400">/60</span>
        @endif
        <x-slot:hint>{{ $summary['band'] ?? 'No respondents yet' }}</x-slot:hint>
      </x-stat-card>

      <x-stat-card tone="brand" label="Courses evaluated">
        <x-slot:icon><flux:icon.check-circle variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($summary['courses_scored']) }}<span class="text-base font-normal text-zinc-500 dark:text-zinc-400"> / {{ number_format($summary['courses_total']) }}</span>
        <x-slot:hint>With at least one respondent</x-slot:hint>
      </x-stat-card>

      <x-stat-card :tone="$summary['courses_unscored'] > 0 ? 'warning' : 'muted'" label="No respondent">
        <x-slot:icon><flux:icon.clock variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($summary['courses_unscored']) }}
        <x-slot:hint>Courses nobody has evaluated yet</x-slot:hint>
        @if ($summary['courses_unscored'] > 0)
          <x-slot:action>
            <flux:button size="sm" variant="ghost" wire:click="$dispatch('admin-report-quick-filter', { filter: 'no-respondent' })">
              Show these
            </flux:button>
          </x-slot:action>
        @endif
      </x-stat-card>
    </div>

    {{-- ===================================================== Table --}}
    {{-- Admin-only route; the check here keeps a non-admin from ever mounting the table. --}}
    @if ($isAdmin)
      <livewire:admin.report.report-table
        :session-id="$sessionId"
        :faculty-id="$facultyId"
        :department-id="$departmentId"
        :key="$tableKey"
      />
    @endif
  </div>
</div>
