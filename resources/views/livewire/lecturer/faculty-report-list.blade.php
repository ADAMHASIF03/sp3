<div>
  <div class="mx-auto max-w-[85rem] space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Dean → Laporan Fakulti. Flux free components only. --}}
    @include('partials.report-export-status')

    <div>
      <flux:heading size="xl" level="1" class="font-serif">Laporan Fakulti</flux:heading>
      <flux:text class="mt-1">
        Keputusan penilaian bagi pensyarah di {{ auth()->user()->lecturer->faculty?->faculty_name ?? 'fakulti anda' }}. Hanya sesi yang keputusannya telah dikeluarkan oleh pentadbir dipaparkan di sini.
      </flux:text>
    </div>

    <flux:card class="overflow-hidden p-0">
      {{-- Filters --}}
      <div class="flex flex-col gap-3 border-b border-zinc-200 px-6 py-4 lg:flex-row lg:items-end dark:border-white/10">
        <div class="w-full lg:w-64">
          {{-- .live.debounce: search as you type, one request per pause. --}}
          <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search lecturer…" label="Search" />
        </div>

        <div class="w-full min-w-0 lg:flex-1">
          {{-- .live: the session filters the table and enables the PDF, so it applies as soon as it is picked. --}}
          <flux:select wire:model.live="academicSessionFilter" label="Academic session">
            <flux:select.option value="">All sessions</flux:select.option>
            @foreach ($academicSessions as $session)
              <flux:select.option value="{{ $session->academic_sessions_id }}">
                {{ $session->academic_year }} — Sem {{ $session->term }} ({{ $session->session_code }}) — {{ $session->programmeType->name ?? 'No type' }}@if ($session->status === 'Y') (Aktif)@endif
              </flux:select.option>
            @endforeach
          </flux:select>
        </div>

        <div class="flex shrink-0 gap-2">
          <flux:button variant="ghost" icon="x-mark" wire:click="clearAllFilters">Clear all</flux:button>
          {{-- Queued export: Flux shows its spinner while exportListToPdf() runs;
               report-export-status above follows the job itself. --}}
          <flux:button variant="primary" icon="arrow-down-tray" wire:click="exportListToPdf"
            :disabled="$exportStatus === 'queued' || blank($academicSessionFilter)">
            Export PDF
          </flux:button>
        </div>
      </div>

      @if (blank($academicSessionFilter))
        <flux:text class="border-b border-zinc-200 px-6 py-2.5 text-xs dark:border-white/10">
          Select an academic session to enable PDF export.
        </flux:text>
      @endif

      @if ($reportData->count() > 0)
        <div class="table-brand">
          <flux:table>
            <flux:table.columns>
              <flux:table.column>Lecturer</flux:table.column>
              <flux:table.column>Staff no.</flux:table.column>
              <flux:table.column>Course</flux:table.column>
              <flux:table.column align="end">Score</flux:table.column>
              <flux:table.column>Performance level</flux:table.column>
              <flux:table.column align="end"><span class="sr-only">Actions</span></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
              @foreach ($reportData as $assignment)
                <flux:table.row wire:key="row-{{ $assignment->id }}">
                  <flux:table.cell>
                    <div class="font-medium text-zinc-800 dark:text-white">{{ $assignment->lecturer?->user?->name ?? 'N/A' }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                      {{ $assignment->academicSession?->academic_year ?? 'N/A' }} · Sem {{ $assignment->academicSession?->term ?? 'N/A' }}
                    </div>
                  </flux:table.cell>
                  <flux:table.cell>{{ $assignment->lecturer?->staff_number ?? 'N/A' }}</flux:table.cell>
                  <flux:table.cell class="max-w-[28rem] whitespace-normal">
                    <div class="font-medium text-zinc-800 dark:text-white">{{ $assignment->course?->course_code ?? 'N/A' }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $assignment->course?->course_name ?? 'N/A' }}</div>
                  </flux:table.cell>
                  <flux:table.cell align="end" class="tabular-nums">
                    @if ((int) $assignment->respondent_count === 0)
                      <span class="text-zinc-400">—</span>
                    @else
                      <span class="font-semibold text-zinc-800 dark:text-white">{{ number_format($this->normalizedScore($assignment->avg_score, $assignment->respondent_count), 2) }}</span><span class="text-xs text-zinc-500">/60</span>
                    @endif
                  </flux:table.cell>
                  <flux:table.cell>
                    <span class="{{ $this->bandColor($assignment->avg_score, $assignment->respondent_count) }} text-sm font-semibold">
                      {{ $this->bandFor($assignment->avg_score, $assignment->respondent_count) }}
                    </span>
                  </flux:table.cell>
                  <flux:table.cell align="end">
                    <flux:button size="sm" variant="primary" icon="eye" wire:navigate
                      :href="route('lecturer.faculty-report.view', [
                          'lecturer_id'          => $assignment->lecturer_id,
                          'course_id'            => $assignment->course_id,
                          'academic_sessions_id' => $assignment->academic_sessions_id,
                      ])">
                      View report
                    </flux:button>
                  </flux:table.cell>
                </flux:table.row>
              @endforeach
            </flux:table.rows>
          </flux:table>
        </div>

        {{-- Faculty average (was the table footer row). --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-200 bg-zinc-50 px-6 py-4 dark:border-white/10 dark:bg-white/5">
          <div>
            <flux:heading>Purata Keseluruhan Fakulti</flux:heading>
            <flux:text class="text-xs">{{ $summary['courses_scored'] }} daripada {{ $summary['courses_total'] }} kursus dinilai</flux:text>
          </div>
          <div class="text-lg font-semibold tabular-nums text-zinc-800 dark:text-white">
            @if ($summary['average'] !== null)
              {{ number_format($summary['average'], 2) }}<span class="text-sm font-normal text-zinc-500">/60</span>
            @else
              —
            @endif
          </div>
        </div>
      @else
        <div class="px-6 py-12 text-center">
          <flux:heading>No reports found</flux:heading>
          <flux:text class="mt-1">No teaching assignments match your filters for this faculty.</flux:text>
        </div>
      @endif
    </flux:card>
  </div>
</div>
