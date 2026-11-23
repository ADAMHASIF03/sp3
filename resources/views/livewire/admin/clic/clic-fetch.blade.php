<div>
  <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14"
       @if ($this->run?->isActive()) wire:poll.3s @endif>
    {{-- Admin → Data Import → Fetch from CLiC. Flux free components only.
         Every wire:model / wire:click target is the same as before the redesign. --}}

    @php
      // Run status → badge colour and label (clic_fetch_runs.status).
      $runBadge = [
          'queued'    => ['zinc',  'Queued'],
          'running'   => ['blue',  'Running'],
          'previewed' => ['green', 'Previewed'],
          'failed'    => ['red',   'Failed'],
      ];
    @endphp

    <div>
      <flux:heading size="xl" level="1" class="font-serif">Fetch from CLiC</flux:heading>
      <flux:text class="mt-1">
        Reads CLiC directly (read-only) instead of uploading CSV files.
        Preview shows what would change in SP3; nothing is written yet.
      </flux:text>
    </div>

    {{-- ==================================================== START A FETCH --}}
    <flux:card class="space-y-4">
      @if (! $this->clic['configured'])
        <flux:callout variant="warning" icon="exclamation-triangle" heading="The CLiC connection is not set up.">
          <flux:callout.text>
            Fill in <code class="font-mono">CLIC_DB_HOST</code>, <code class="font-mono">CLIC_DB_USERNAME</code>
            and <code class="font-mono">CLIC_DB_PASSWORD</code> in <code class="font-mono">.env</code>
            with the read-only account from BTM.
          </flux:callout.text>
        </flux:callout>
      @elseif ($this->clic['error'])
        <flux:callout variant="danger" icon="x-circle">
          <flux:callout.text>{{ $this->clic['error'] }}</flux:callout.text>
          <x-slot name="actions">
            <flux:button size="sm" icon="arrow-path" wire:click="refreshSessions">Try again</flux:button>
          </x-slot>
        </flux:callout>
      @else
        <form wire:submit="preview" class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
          <flux:select wire:model="sessionCode" label="CLiC session" placeholder="Choose a session…">
            @foreach ($this->clic['sessions'] as $s)
              <flux:select.option value="{{ $s['code'] }}">{{ $s['code'] }} — {{ $s['name'] }}</flux:select.option>
            @endforeach
          </flux:select>

          {{-- Flux shows its own spinner while the submit runs. --}}
          <flux:button type="submit" variant="primary" icon="eye" :disabled="(bool) $this->run?->isActive()">
            Preview
          </flux:button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
          <flux:text class="text-xs">Only sessions CLiC has open (status Y) are listed.</flux:text>
          <flux:button size="xs" variant="ghost" icon="arrow-path" wire:click="refreshSessions">Refresh list</flux:button>
        </div>
      @endif
    </flux:card>

    {{-- ==================================================== CURRENT RUN --}}
    @if ($run = $this->run)
      @php([$runColour, $runLabel] = $runBadge[$run->status] ?? ['zinc', ucfirst($run->status)])

      <flux:card class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <flux:heading size="lg">Run #{{ $run->id }} — session {{ $run->session_code }}</flux:heading>
            <flux:text class="mt-1">
              Started by {{ $run->user->name ?? 'unknown' }} on {{ $run->created_at?->format('d M Y, h:i A') }}
              @if ($run->finished_at) · finished {{ $run->finished_at->format('h:i A') }} @endif
            </flux:text>
          </div>
          <flux:badge size="sm" :color="$runColour">{{ $runLabel }}</flux:badge>
        </div>

        <div aria-live="polite">
          @if ($run->isActive())
            <div class="flex items-center gap-3">
              <flux:icon.loading class="size-5 text-brand-700 dark:text-brand-300" />
              <flux:text>
                @if ($run->status === 'queued' || $run->reference_status === 'queued' || $run->enrolment_status === 'queued')
                  Waiting for the import worker…
                @elseif ($run->status === 'running')
                  Reading CLiC…
                @elseif ($run->reference_status === 'running')
                  Applying reference data to SP3…
                @else
                  Applying students &amp; enrolment to SP3…
                @endif
              </flux:text>
            </div>
          @elseif ($run->status === 'failed')
            <flux:callout variant="danger" icon="x-circle" heading="The preview failed.">
              <flux:callout.text class="break-words font-mono text-xs">{{ $run->error }}</flux:callout.text>
            </flux:callout>
          @elseif ($run->report)
            @php($sections = $run->orderedSections())

            {{-- Summary: one row per section --}}
            <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
              <flux:table>
                <flux:table.columns>
                  <flux:table.column>#</flux:table.column>
                  <flux:table.column>Section</flux:table.column>
                  <flux:table.column align="end">New</flux:table.column>
                  <flux:table.column align="end">Updated</flux:table.column>
                  <flux:table.column align="end">Unchanged</flux:table.column>
                  <flux:table.column align="end">Remove</flux:table.column>
                  <flux:table.column align="end">Skipped</flux:table.column>
                  <flux:table.column align="end">To check</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                  @foreach ($sections as $s)
                    @php($flags = array_sum($s['flag_kinds'] ?? []))
                    <flux:table.row wire:key="sum-{{ $loop->index }}">
                      <flux:table.cell>{{ $loop->iteration }}</flux:table.cell>
                      <flux:table.cell variant="strong">{{ $s['label'] }}</flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['new']) }}</flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['updated']) }}</flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">{{ number_format($s['unchanged']) }}</flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">
                        @if ($s['removed'] ?? 0)
                          <flux:badge size="sm" color="red">{{ number_format($s['removed']) }}</flux:badge>
                        @else
                          0
                        @endif
                      </flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">
                        @if ($s['skipped'])
                          <flux:badge size="sm" color="amber">{{ number_format($s['skipped']) }}</flux:badge>
                        @else
                          0
                        @endif
                      </flux:table.cell>
                      <flux:table.cell align="end" class="tabular-nums">
                        @if ($flags)
                          <flux:badge size="sm" color="amber">{{ number_format($flags) }}</flux:badge>
                        @else
                          0
                        @endif
                      </flux:table.cell>
                    </flux:table.row>
                  @endforeach
                </flux:table.rows>
              </flux:table>
            </div>

            {{-- Apply, in two groups. Group 2 waits for group 1. --}}
            <div class="mt-6 grid gap-4 lg:grid-cols-2">
              <x-import.step number="1" title="Reference data">
                <x-slot:description>
                  Faculty, programme, academic session, course, course ↔ programme. Nothing is ever deleted.
                  New session rows start as status N — set their dates and evaluation window in Academic Session afterwards.
                </x-slot:description>

                @if ($run->reference_status === 'applied')
                  <flux:callout variant="success" icon="check-circle" heading="Applied {{ $run->reference_applied_at?->format('d M Y, h:i A') }}">
                    <flux:callout.text>
                      {{ collect($run->reference_result ?? [])->map(fn ($n, $k) => str_replace('_', ' ↔ ', $k) . ' ' . $n)->implode(', ') }}
                    </flux:callout.text>
                  </flux:callout>
                @elseif ($run->referenceChanges() === 0)
                  <flux:text>SP3 already matches CLiC. Nothing to apply.</flux:text>
                @else
                  @if ($run->reference_status === 'failed')
                    <flux:callout variant="danger" icon="x-circle">
                      <flux:callout.text class="break-words text-xs">{{ $run->reference_error }}</flux:callout.text>
                    </flux:callout>
                  @endif

                  <flux:button variant="primary" icon="arrow-down-tray"
                               wire:click="applyReference"
                               wire:confirm="Write {{ number_format($run->referenceChanges()) }} reference changes from CLiC into SP3?">
                    Apply reference data ({{ number_format($run->referenceChanges()) }})
                  </flux:button>
                @endif
              </x-import.step>

              <x-import.step number="2" title="Students, enrolment & lecturers" :needs="$run->referenceReady() ? null : 'step 1'">
                <x-slot:description>
                  Students and their sign-in, this semester's courses, lecturers teaching this session and
                  the lecturer pool. Students who left are signed out; a dropped course loses its unused
                  lecturer choices. Evaluations are never deleted.
                </x-slot:description>

                @if ($run->enrolment_status === 'applied')
                  <flux:callout variant="success" icon="check-circle" heading="Applied {{ $run->enrolment_applied_at?->format('d M Y, h:i A') }}">
                    <flux:callout.text>
                      {{ collect($run->enrolment_result ?? [])->map(fn ($n, $k) => str_replace('_', ' ', $k) . ' ' . $n)->implode(', ') }}
                    </flux:callout.text>
                    @if ($run->enrolment_confirmed_at)
                      <flux:callout.text>Applied past a safety limit, confirmed {{ $run->enrolment_confirmed_at->format('d M Y, h:i A') }}.</flux:callout.text>
                    @endif
                    <flux:callout.text>Only the removals and sign-outs shown in this preview were carried out. Any new ones from CLiC wait for the next preview.</flux:callout.text>
                  </flux:callout>
                @elseif (! $run->referenceReady())
                  <div class="space-y-2">
                    <flux:button icon="arrow-down-tray" disabled>Apply students &amp; enrolment</flux:button>
                    <flux:text class="text-xs">Apply reference data first.</flux:text>
                  </div>
                @elseif ($run->enrolmentChanges() === 0)
                  <flux:text>SP3 already matches CLiC. Nothing to apply.</flux:text>
                @elseif (! $run->hasApprovalList())
                  <div class="space-y-2">
                    <flux:button icon="arrow-down-tray" disabled>Apply students &amp; enrolment</flux:button>
                    <flux:text class="text-xs">This preview is older than the safety limits. Run Preview again.</flux:text>
                  </div>
                @else
                  @if ($run->enrolment_status === 'failed')
                    <flux:callout variant="danger" icon="x-circle">
                      <flux:callout.text class="break-words text-xs">{{ $run->enrolment_error }}</flux:callout.text>
                    </flux:callout>
                  @endif

                  @if (($breaches = $run->limitBreaches()) !== [])
                    <flux:callout variant="warning" icon="exclamation-triangle" heading="Check these numbers before applying">
                      {{-- One line per breach: callout.text may render a <p>, which can't hold a <ul>. --}}
                      @foreach ($breaches as $message)
                        <flux:callout.text>• {{ $message }}</flux:callout.text>
                      @endforeach
                      <flux:callout.text>
                        This usually means CLiC is half-loaded or a view is broken, not that students really left.
                        Open the sections below and compare with CLiC first.
                      </flux:callout.text>
                    </flux:callout>

                    <flux:checkbox wire:model="confirmLimits" label="I have checked these numbers against CLiC and want to apply anyway." />
                  @endif

                  <flux:button variant="primary" icon="arrow-down-tray"
                               wire:click="applyEnrolment"
                               wire:confirm="Write {{ number_format($run->enrolmentChanges()) }} student, sign-in and enrolment changes from CLiC into SP3?">
                    Apply students &amp; enrolment ({{ number_format($run->enrolmentChanges()) }})
                  </flux:button>
                @endif
              </x-import.step>
            </div>

            {{-- Detail per section. Native <details> (Flux free has no accordion);
                 wire:ignore.self keeps a section open when the page polls. --}}
            <div class="mt-6 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 dark:divide-white/10 dark:border-white/10">
              @foreach ($sections as $s)
                <details class="group" wire:key="det-{{ $loop->index }}" wire:ignore.self>
                  <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3 hover:bg-brand-50 dark:hover:bg-white/5 [&::-webkit-details-marker]:hidden">
                    <flux:icon.chevron-right variant="micro" class="text-zinc-400 transition-transform group-open:rotate-90" />
                    <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $loop->iteration }} · {{ $s['label'] }}</span>
                    <span class="ms-auto flex flex-wrap justify-end gap-1">
                      <flux:badge size="sm" :color="$s['new'] ? 'green' : 'zinc'">{{ number_format($s['new']) }} new</flux:badge>
                      <flux:badge size="sm" :color="$s['updated'] ? 'blue' : 'zinc'">{{ number_format($s['updated']) }} updated</flux:badge>
                      @if ($s['skipped'])
                        <flux:badge size="sm" color="amber">{{ number_format($s['skipped']) }} skipped</flux:badge>
                      @endif
                    </span>
                  </summary>

                  <div class="space-y-4 px-4 pb-4 pt-1">
                    @if ($s['note'])
                      <flux:text>{{ $s['note'] }}</flux:text>
                    @endif

                    @if ($s['skip_kinds'])
                      <div class="space-y-2">
                        <flux:heading size="sm">Skipped, by reason</flux:heading>
                        <div class="flex flex-wrap gap-1">
                          @foreach ($s['skip_kinds'] as $kind => $count)
                            <flux:badge size="sm" color="amber">{{ $kind }}: {{ number_format($count) }}</flux:badge>
                          @endforeach
                        </div>

                        <div class="table-brand max-h-72 overflow-auto rounded-lg border border-zinc-200 dark:border-white/10">
                          <flux:table>
                            <flux:table.columns>
                              <flux:table.column>Code</flux:table.column>
                              <flux:table.column>Reason</flux:table.column>
                              <flux:table.column>Detail</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                              @foreach ($s['skipped_rows'] as $r)
                                <flux:table.row>
                                  <flux:table.cell class="font-mono text-xs">{{ $r['key'] }}</flux:table.cell>
                                  <flux:table.cell class="text-xs">{{ $r['kind'] }}</flux:table.cell>
                                  <flux:table.cell class="whitespace-normal text-xs">{{ $r['detail'] }}</flux:table.cell>
                                </flux:table.row>
                              @endforeach
                            </flux:table.rows>
                          </flux:table>
                        </div>
                        @if ($s['skipped'] > count($s['skipped_rows']))
                          <flux:text class="text-xs">First {{ count($s['skipped_rows']) }} of {{ number_format($s['skipped']) }} shown.</flux:text>
                        @endif
                      </div>
                    @endif

                    @if (! empty($s['flag_kinds']))
                      <div class="space-y-2">
                        <flux:heading size="sm">Included, but check</flux:heading>
                        <div class="flex flex-wrap gap-1">
                          @foreach ($s['flag_kinds'] as $kind => $count)
                            <flux:badge size="sm" color="amber">{{ $kind }}: {{ number_format($count) }}</flux:badge>
                          @endforeach
                        </div>

                        <div class="table-brand max-h-72 overflow-auto rounded-lg border border-zinc-200 dark:border-white/10">
                          <flux:table>
                            <flux:table.columns>
                              <flux:table.column>Code</flux:table.column>
                              <flux:table.column>What to check</flux:table.column>
                              <flux:table.column>Detail</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                              @foreach ($s['flag_rows'] as $r)
                                <flux:table.row>
                                  <flux:table.cell class="font-mono text-xs">{{ $r['key'] }}</flux:table.cell>
                                  <flux:table.cell class="text-xs">{{ $r['kind'] }}</flux:table.cell>
                                  <flux:table.cell class="whitespace-normal text-xs">{{ $r['detail'] }}</flux:table.cell>
                                </flux:table.row>
                              @endforeach
                            </flux:table.rows>
                          </flux:table>
                        </div>
                      </div>
                    @endif

                    @if ($s['changes'])
                      <div class="space-y-2">
                        <flux:heading size="sm">Changes</flux:heading>
                        <div class="table-brand max-h-96 overflow-auto rounded-lg border border-zinc-200 dark:border-white/10">
                          <flux:table>
                            <flux:table.columns>
                              <flux:table.column>Code</flux:table.column>
                              <flux:table.column>Change</flux:table.column>
                              <flux:table.column>Values</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                              @foreach ($s['changes'] as $c)
                                <flux:table.row>
                                  <flux:table.cell class="align-top font-mono text-xs">{{ $c['key'] }}</flux:table.cell>
                                  <flux:table.cell class="align-top">
                                    @switch($c['action'])
                                      @case('new')     <flux:badge size="sm" color="green">New</flux:badge> @break
                                      @case('updated') <flux:badge size="sm" color="blue">Updated</flux:badge> @break
                                      @case('remove')  <flux:badge size="sm" color="red">Remove</flux:badge> @break
                                      @default         <flux:badge size="sm" color="zinc">{{ $c['action'] }}</flux:badge>
                                    @endswitch
                                  </flux:table.cell>
                                  <flux:table.cell class="whitespace-normal text-xs">
                                    @foreach ($c['fields'] as $field => $value)
                                      <div>
                                        <span class="text-zinc-500 dark:text-zinc-400">{{ $field }}:</span>
                                        @if (is_array($value))
                                          <span class="line-through">{{ $value['from'] ?? '—' }}</span> → {{ $value['to'] ?? '—' }}
                                        @else
                                          {{ $value ?? '—' }}
                                        @endif
                                      </div>
                                    @endforeach
                                  </flux:table.cell>
                                </flux:table.row>
                              @endforeach
                            </flux:table.rows>
                          </flux:table>
                        </div>
                        @php($changeTotal = $s['new'] + $s['updated'] + ($s['removed'] ?? 0))
                        @if ($changeTotal > count($s['changes']))
                          <flux:text class="text-xs">First {{ count($s['changes']) }} of {{ number_format($changeTotal) }} shown.</flux:text>
                        @endif
                      </div>
                    @elseif (! $s['skip_kinds'] && empty($s['flag_kinds']) && ! $s['note'])
                      <flux:text>Nothing to change.</flux:text>
                    @endif
                  </div>
                </details>
              @endforeach
            </div>

            <flux:text class="mt-4 text-xs">The preview never changes SP3 — only the Apply buttons above do.</flux:text>
          @endif
        </div>
      </flux:card>
    @endif

    {{-- ==================================================== HISTORY --}}
    @if ($this->recentRuns->isNotEmpty())
      <flux:card class="overflow-hidden p-0">
        <div class="px-6 pt-5 pb-4">
          <flux:heading size="lg">Recent runs</flux:heading>
        </div>
        <div class="table-brand">
          <flux:table>
            <flux:table.columns>
              <flux:table.column>Run</flux:table.column>
              <flux:table.column>Session</flux:table.column>
              <flux:table.column>Status</flux:table.column>
              <flux:table.column>By</flux:table.column>
              <flux:table.column>When</flux:table.column>
              <flux:table.column align="end"><span class="sr-only">Actions</span></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
              @foreach ($this->recentRuns as $r)
                @php([$colour, $label] = $runBadge[$r->status] ?? ['zinc', ucfirst($r->status)])
                <flux:table.row wire:key="run-{{ $r->id }}">
                  <flux:table.cell variant="strong">#{{ $r->id }}</flux:table.cell>
                  <flux:table.cell>{{ $r->session_code }}</flux:table.cell>
                  <flux:table.cell><flux:badge size="sm" :color="$colour">{{ $label }}</flux:badge></flux:table.cell>
                  <flux:table.cell>{{ $r->user->name ?? '—' }}</flux:table.cell>
                  <flux:table.cell>{{ $r->created_at?->format('d M Y, h:i A') }}</flux:table.cell>
                  <flux:table.cell align="end">
                    @if ($r->id !== $runId)
                      <flux:button size="sm" variant="ghost" icon="eye" wire:click="showRun({{ $r->id }})">View</flux:button>
                    @else
                      <flux:badge size="sm" color="blue">Showing</flux:badge>
                    @endif
                  </flux:table.cell>
                </flux:table.row>
              @endforeach
            </flux:table.rows>
          </flux:table>
        </div>
      </flux:card>
    @endif

  </div>
</div>
