<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    @include('partials.report-export-status')

    {{-- Header --}}
    <div class="mb-4">
      <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Laporan Jabatan</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        Keputusan penilaian bagi pensyarah di {{ $department->name }}{{ $department->faculty ? ', ' . $department->faculty->faculty_name : '' }}. Hanya sesi yang keputusannya telah dikeluarkan oleh pentadbir dipaparkan di sini.
      </p>
    </div>

    {{-- Session + export. The session drives the cards, the table and the PDF;
         the table's own search and filters only narrow what is on screen. --}}
    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end">
      <div class="min-w-0 flex-1">
        {{-- .live: the session drives the cards, table and PDF, so they update as
             soon as one is picked (a select, nothing to debounce). Full width so the
             long programme-type names are readable. Only sessions this department
             taught in; active first. --}}
        <flux:select wire:model.live="academicSessionFilter" label="Sesi akademik">
          <flux:select.option value="">All sessions</flux:select.option>
          @foreach ($academicSessions as $session)
            <flux:select.option value="{{ $session->academic_sessions_id }}">
              @if ($session->status === 'Y')● Aktif · @endif{{ $session->academic_year }} · Sem {{ $session->term }} · {{ $session->programmeType->name ?? 'No type' }} ({{ $session->session_code }})
            </flux:select.option>
          @endforeach
        </flux:select>
        @if ($sessionId === null)
          <flux:text class="mt-1.5 text-xs">Select an academic session to enable PDF export.</flux:text>
        @endif
      </div>

      {{-- Official department report (formatted, queued). The table's own
           export button gives the raw rows as Excel/CSV. Flux shows its own
           spinner while exportListToPdf() runs. --}}
      <flux:button variant="primary" icon="arrow-down-tray" class="shrink-0"
        wire:click="exportListToPdf"
        title="Laporan jabatan rasmi (PDF) bagi sesi yang dipilih"
        :disabled="$exportStatus === 'queued' || $sessionId === null">
        Export PDF
      </flux:button>
    </div>

    {{-- Stat cards (same style as Admin → Department). Replace the old table
         footer row "Purata Keseluruhan Jabatan". --}}
    @php
      $avg  = $summary['average'];
      $tone = match (true) {
          $avg === null           => 'text-[var(--color-muted)]',
          round($avg) >= 37       => 'text-success',
          round($avg) >= 25       => 'text-warning',
          default                 => 'text-danger',
      };
      $tint = match (true) {
          $avg === null           => 'bg-zinc-100 dark:bg-zinc-700',
          round($avg) >= 37       => 'bg-success-tint',
          round($avg) >= 25       => 'bg-warning-tint',
          default                 => 'bg-danger-tint',
      };
    @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
      <div class="rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white p-5 shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]">
        <div class="flex items-center gap-2 text-sm font-medium {{ $tone }}">
          <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $tint }}">
            <flux:icon.chart-bar variant="mini" class="size-4" />
          </span>
          Purata keseluruhan jabatan
        </div>
        <p class="mt-3 text-3xl font-semibold tabular-nums text-[var(--color-ink)]">
          @if ($avg !== null)
            {{ number_format($avg, 2) }}<span class="text-base font-medium text-[var(--color-muted)]">/60</span>
          @else
            —
          @endif
        </p>
        <p class="mt-1 text-xs font-medium {{ $tone }}">{{ $summary['band'] ?? 'No respondents yet' }}</p>
      </div>

      <div class="flex flex-col rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white p-5 shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]">
        <div class="flex items-center gap-2 text-sm font-medium text-brand-800 dark:text-brand-200">
          <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-white/10">
            <flux:icon.clipboard-document-check variant="mini" class="size-4" />
          </span>
          Kursus dinilai
        </div>
        <p class="mt-3 text-3xl font-semibold tabular-nums text-[var(--color-ink)]">
          {{ $summary['courses_scored'] }}<span class="text-base font-medium text-[var(--color-muted)]"> / {{ $summary['courses_total'] }}</span>
        </p>
        @if ($summary['courses_unscored'] > 0)
          <p class="mt-1 text-xs text-warning">{{ $summary['courses_unscored'] }} course(s) with no respondent yet</p>
          {{-- Client-side event: DepartmentReportTable::applyQuickFilter() whitelists the key. --}}
          <flux:button size="sm" variant="outline" icon:trailing="arrow-down" class="mt-4"
            wire:click="$dispatch('department-report-quick-filter', { filter: 'no-respondent' })">
            Show these
          </flux:button>
        @else
          <p class="mt-1 text-xs text-[var(--color-muted)]">Courses with at least one respondent</p>
        @endif
      </div>
    </div>

    {{-- Table (PowerGrid, SP3 theme). Re-mounted when the session changes
         (:key), so its locked sessionId always matches the page. --}}
    <livewire:lecturer.department-report-table
      :session-id="$sessionId"
      :key="'department-report-table-' . ($sessionId ?? 'all')" />
  </div>
</div>
