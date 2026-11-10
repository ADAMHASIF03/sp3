<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    @include('partials.report-export-status')

    {{-- Header --}}
    <div class="mb-4">
      <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Laporan Jabatan</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        Keputusan penilaian bagi pensyarah di {{ $department->name }}{{ $department->faculty ? ', ' . $department->faculty->faculty_name : '' }}.
      </p>
    </div>

    {{-- Session + export. The session drives the cards, the table and the PDF;
         the table's own search and filters only narrow what is on screen. --}}
    <div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end">
      <div class="min-w-0 flex-1">
        <label for="dept-report-session" class="mb-1.5 block text-xs font-semibold uppercase tracking-[0.02em] text-brand-800 dark:text-brand-200">
          Sesi akademik
        </label>
        {{-- Full width so the long programme-type names are readable. Only
             sessions this department taught in; active first. --}}
        <select id="dept-report-session" wire:model.live="academicSessionFilter" class="skydash-select h-11 w-full text-sm">
          <option value="">All sessions</option>
          @foreach ($academicSessions as $session)
            <option value="{{ $session->academic_sessions_id }}">
              @if ($session->status === 'Y')● Aktif · @endif{{ $session->academic_year }} · Sem {{ $session->term }} · {{ $session->programmeType->name ?? 'No type' }} ({{ $session->session_code }})
            </option>
          @endforeach
        </select>
        @if ($sessionId === null)
          <p class="mt-1.5 text-xs text-[var(--color-muted)]">Select an academic session to enable PDF export.</p>
        @endif
      </div>

      {{-- Official department report (formatted, queued). The table's own
           export button gives the raw rows as Excel/CSV. h-11 on both this
           button and the select keeps them the same height. --}}
      <button type="button" wire:click="exportListToPdf"
        wire:loading.attr="disabled" wire:target="exportListToPdf"
        title="Laporan jabatan rasmi (PDF) bagi sesi yang dipilih"
        @disabled($exportStatus === 'queued' || $sessionId === null)
        class="inline-flex h-11 shrink-0 items-center justify-center gap-x-2 rounded-lg bg-brand-800 px-5 text-sm font-semibold text-white transition hover:bg-brand-900 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-brand-300 dark:text-brand-900 dark:hover:bg-brand-200">
        <svg wire:loading wire:target="exportListToPdf" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        <flux:icon.arrow-down-tray wire:loading.remove wire:target="exportListToPdf" variant="mini" class="size-4" />
        <span wire:loading.remove wire:target="exportListToPdf">Export PDF</span>
        <span wire:loading wire:target="exportListToPdf">Generating...</span>
      </button>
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
          <button type="button"
            wire:click="$dispatch('department-report-quick-filter', { filter: 'no-respondent' })"
            class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-lg border border-brand-800 px-3 py-1.5 text-sm font-medium text-brand-800 transition hover:bg-brand-800 hover:text-white dark:border-brand-300 dark:text-brand-300 dark:hover:bg-brand-300 dark:hover:text-brand-900">
            Show these
            <flux:icon.arrow-down variant="micro" class="size-3.5" />
          </button>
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
