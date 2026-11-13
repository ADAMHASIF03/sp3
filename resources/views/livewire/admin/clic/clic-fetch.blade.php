<div>
<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14"
     @if ($this->run?->isActive()) wire:poll.3s @endif>
    <div class="mx-auto max-w-5xl space-y-6">

        {{-- ==================== Start a fetch ==================== --}}
        <div class="skydash-card">
            <div class="skydash-card-head">
                <h2 class="skydash-card-title text-xl sm:text-2xl">Fetch from CLiC</h2>
                <p class="skydash-card-sub">
                    Reads CLiC directly (read-only) instead of uploading CSV files.
                    Preview shows what would change in SP3; nothing is written yet.
                </p>
            </div>

            <div class="mt-6 space-y-4">
                @if (! $this->clic['configured'])
                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-900/20 dark:text-amber-300" role="status">
                        The CLiC connection is not set up. Fill in <code class="font-mono">CLIC_DB_HOST</code>,
                        <code class="font-mono">CLIC_DB_USERNAME</code> and <code class="font-mono">CLIC_DB_PASSWORD</code>
                        in <code class="font-mono">.env</code> with the read-only account from BTM.
                    </div>
                @elseif ($this->clic['error'])
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-400" role="alert">
                        {{ $this->clic['error'] }}
                        <button type="button" wire:click="refreshSessions" class="ml-2 underline">Try again</button>
                    </div>
                @else
                    <form wire:submit="preview" class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end">
                        <div>
                            <label for="sessionCode" class="skydash-label">CLiC session</label>
                            <select id="sessionCode" wire:model="sessionCode" class="skydash-select w-full">
                                <option value="">— Choose a session —</option>
                                @foreach ($this->clic['sessions'] as $s)
                                    <option value="{{ $s['code'] }}">{{ $s['code'] }} — {{ $s['name'] }}</option>
                                @endforeach
                            </select>
                            @error('sessionCode') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                            <p class="mt-1 text-xs text-gray-500 dark:text-neutral-400">
                                Only sessions CLiC has open (status Y) are listed.
                                <button type="button" wire:click="refreshSessions" class="underline">Refresh list</button>
                            </p>
                        </div>

                        <button type="submit"
                                class="skydash-btn skydash-btn-primary"
                                wire:loading.attr="disabled" wire:target="preview"
                                @disabled($this->run?->isActive())>
                            <span wire:loading.remove wire:target="preview">Preview</span>
                            <span wire:loading wire:target="preview">Queuing…</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- ==================== Current run ==================== --}}
        @if ($run = $this->run)
            <div class="skydash-card">
                <div class="skydash-card-head">
                    <h3 class="skydash-card-title text-lg">
                        Run #{{ $run->id }} — session {{ $run->session_code }}
                    </h3>
                    <p class="skydash-card-sub">
                        Started by {{ $run->user->name ?? 'unknown' }} on {{ $run->created_at?->format('d M Y, h:i A') }}
                        @if ($run->finished_at) · finished {{ $run->finished_at->format('h:i A') }} @endif
                    </p>
                </div>

                <div class="mt-4" aria-live="polite">
                    @if ($run->isActive())
                        <div class="flex items-center gap-3 text-sm text-gray-700 dark:text-neutral-300">
                            <span class="inline-block size-5 animate-spin rounded-full border-2 border-current border-t-transparent text-[var(--skydash-primary-600)]" aria-hidden="true"></span>
                            @if ($run->status === 'queued' || $run->reference_status === 'queued' || $run->enrolment_status === 'queued')
                                Waiting for the import worker…
                            @elseif ($run->status === 'running')
                                Reading CLiC…
                            @elseif ($run->reference_status === 'running')
                                Applying reference data to SP3…
                            @else
                                Applying students &amp; enrolment to SP3…
                            @endif
                        </div>
                    @elseif ($run->status === 'failed')
                        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-900/20 dark:text-red-400" role="alert">
                            <p class="font-medium">The preview failed.</p>
                            <p class="mt-1 break-words font-mono text-xs">{{ $run->error }}</p>
                        </div>
                    @elseif ($run->report)
                        @php($sections = $run->orderedSections())

                        {{-- Summary table: one row per section --}}
                        <div class="overflow-x-auto">
                            <table class="skydash-table">
                                <thead class="skydash-thead">
                                    <tr>
                                        <th scope="col" class="text-start">#</th>
                                        <th scope="col" class="text-start">Section</th>
                                        <th scope="col" class="text-end">New</th>
                                        <th scope="col" class="text-end">Updated</th>
                                        <th scope="col" class="text-end">Unchanged</th>
                                        <th scope="col" class="text-end">Remove</th>
                                        <th scope="col" class="text-end">Skipped</th>
                                        <th scope="col" class="text-end">To check</th>
                                    </tr>
                                </thead>
                                <tbody class="skydash-tbody">
                                    @foreach ($sections as $s)
                                        @php($flags = array_sum($s['flag_kinds'] ?? []))
                                        <tr wire:key="sum-{{ $loop->index }}">
                                            <td class="text-sm">{{ $loop->iteration }}</td>
                                            <td class="text-sm font-semibold">{{ $s['label'] }}</td>
                                            <td class="text-end text-sm tabular-nums">{{ number_format($s['new']) }}</td>
                                            <td class="text-end text-sm tabular-nums">{{ number_format($s['updated']) }}</td>
                                            <td class="text-end text-sm tabular-nums">{{ number_format($s['unchanged']) }}</td>
                                            <td class="text-end text-sm tabular-nums {{ ($s['removed'] ?? 0) ? 'text-red-600 dark:text-red-400 font-semibold' : '' }}">{{ number_format($s['removed'] ?? 0) }}</td>
                                            <td class="text-end text-sm tabular-nums {{ $s['skipped'] ? 'text-amber-700 dark:text-amber-400 font-semibold' : '' }}">{{ number_format($s['skipped']) }}</td>
                                            <td class="text-end text-sm tabular-nums {{ $flags ? 'text-amber-700 dark:text-amber-400 font-semibold' : '' }}">{{ number_format($flags) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Apply, in two groups. Group 2 waits for group 1. --}}
                        <div class="mt-6 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-lg border p-4" style="border-color: var(--skydash-row-border);">
                                <h4 class="text-sm font-semibold text-gray-800 dark:text-neutral-200">1 · Reference data</h4>
                                <p class="mt-1 text-xs text-gray-600 dark:text-neutral-400">Faculty, programme, academic session, course, course ↔ programme. Nothing is ever deleted. New session rows start as status N — set their dates and evaluation window in Academic Session afterwards.</p>

                                @if ($run->reference_status === 'applied')
                                    <p class="mt-3 text-sm text-emerald-700 dark:text-emerald-400" role="status">
                                        Applied {{ $run->reference_applied_at?->format('d M Y, h:i A') }}:
                                        {{ collect($run->reference_result ?? [])->map(fn ($n, $k) => str_replace('_', ' ↔ ', $k) . ' ' . $n)->implode(', ') }}
                                    </p>
                                @elseif ($run->referenceChanges() === 0)
                                    <p class="mt-3 text-sm text-gray-600 dark:text-neutral-400">SP3 already matches CLiC. Nothing to apply.</p>
                                @else
                                    @if ($run->reference_status === 'failed')
                                        <p class="mt-3 break-words text-xs text-red-600 dark:text-red-400" role="alert">{{ $run->reference_error }}</p>
                                    @endif
                                    <button type="button"
                                            wire:click="applyReference"
                                            wire:confirm="Write {{ number_format($run->referenceChanges()) }} reference changes from CLiC into SP3?"
                                            wire:loading.attr="disabled" wire:target="applyReference"
                                            class="skydash-btn skydash-btn-primary mt-3">
                                        Apply reference data ({{ number_format($run->referenceChanges()) }})
                                    </button>
                                @endif
                            </div>

                            <div class="rounded-lg border p-4" style="border-color: var(--skydash-row-border);">
                                <h4 class="text-sm font-semibold text-gray-800 dark:text-neutral-200">2 · Students, enrolment &amp; lecturers</h4>
                                <p class="mt-1 text-xs text-gray-600 dark:text-neutral-400">
                                    Students and their sign-in, this semester's courses, lecturers teaching this session and
                                    the lecturer pool. Students who left are signed out; a dropped course loses its unused
                                    lecturer choices. Evaluations are never deleted.
                                </p>

                                @if ($run->enrolment_status === 'applied')
                                    <p class="mt-3 text-sm text-emerald-700 dark:text-emerald-400" role="status">
                                        Applied {{ $run->enrolment_applied_at?->format('d M Y, h:i A') }}:
                                        {{ collect($run->enrolment_result ?? [])->map(fn ($n, $k) => str_replace('_', ' ', $k) . ' ' . $n)->implode(', ') }}
                                    </p>
                                    @if ($run->enrolment_confirmed_at)
                                        <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">Applied past a safety limit, confirmed {{ $run->enrolment_confirmed_at->format('d M Y, h:i A') }}.</p>
                                    @endif
                                    <p class="mt-1 text-xs text-gray-500 dark:text-neutral-400">Only the removals and sign-outs shown in this preview were carried out. Any new ones from CLiC wait for the next preview.</p>
                                @elseif (! $run->referenceReady())
                                    <button type="button" class="skydash-btn skydash-btn-secondary mt-3" disabled aria-disabled="true">
                                        Apply students &amp; enrolment
                                    </button>
                                    <p class="mt-2 text-xs text-gray-500 dark:text-neutral-400">Apply reference data first.</p>
                                @elseif ($run->enrolmentChanges() === 0)
                                    <p class="mt-3 text-sm text-gray-600 dark:text-neutral-400">SP3 already matches CLiC. Nothing to apply.</p>
                                @elseif (! $run->hasApprovalList())
                                    <button type="button" class="skydash-btn skydash-btn-secondary mt-3" disabled aria-disabled="true">
                                        Apply students &amp; enrolment
                                    </button>
                                    <p class="mt-2 text-xs text-gray-500 dark:text-neutral-400">This preview is older than the safety limits. Run Preview again.</p>
                                @else
                                    @if ($run->enrolment_status === 'failed')
                                        <p class="mt-3 break-words text-xs text-red-600 dark:text-red-400" role="alert">{{ $run->enrolment_error }}</p>
                                    @endif

                                    @if ($run->limitBreaches() !== [])
                                        <div class="mt-3 rounded-md border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200" role="alert">
                                            <p class="font-semibold">Check these numbers before applying</p>
                                            <ul class="mt-1 list-disc space-y-1 pl-4">
                                                @foreach ($run->limitBreaches() as $message)
                                                    <li>{{ $message }}</li>
                                                @endforeach
                                            </ul>
                                            <p class="mt-2">This usually means CLiC is half-loaded or a view is broken, not that students really left. Open the sections below and compare with CLiC first.</p>
                                            <label class="mt-2 flex items-start gap-2">
                                                <input type="checkbox" wire:model="confirmLimits" class="mt-0.5 rounded border-amber-400">
                                                <span>I have checked these numbers against CLiC and want to apply anyway.</span>
                                            </label>
                                        </div>
                                    @endif

                                    <button type="button"
                                            wire:click="applyEnrolment"
                                            wire:confirm="Write {{ number_format($run->enrolmentChanges()) }} student, sign-in and enrolment changes from CLiC into SP3?"
                                            wire:loading.attr="disabled" wire:target="applyEnrolment"
                                            class="skydash-btn skydash-btn-primary mt-3">
                                        Apply students &amp; enrolment ({{ number_format($run->enrolmentChanges()) }})
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Detail per section --}}
                        <div class="mt-6 space-y-3">
                            @foreach ($sections as $s)
                                <details class="rounded-lg border p-4" style="border-color: var(--skydash-row-border);" wire:key="det-{{ $loop->index }}">
                                    <summary class="cursor-pointer text-sm font-semibold text-gray-800 dark:text-neutral-200">
                                        {{ $loop->iteration }} · {{ $s['label'] }}
                                        <span class="font-normal text-gray-500 dark:text-neutral-400">
                                            — {{ $s['new'] }} new, {{ $s['updated'] }} updated, {{ $s['skipped'] }} skipped
                                        </span>
                                    </summary>

                                    <div class="mt-3 space-y-4 text-sm">
                                        @if ($s['note'])
                                            <p class="text-gray-600 dark:text-neutral-400">{{ $s['note'] }}</p>
                                        @endif

                                        @if ($s['skip_kinds'])
                                            <div>
                                                <h4 class="font-medium text-gray-800 dark:text-neutral-200">Skipped, by reason</h4>
                                                <ul class="mt-1 list-inside list-disc text-gray-700 dark:text-neutral-300">
                                                    @foreach ($s['skip_kinds'] as $kind => $count)
                                                        <li>{{ $kind }}: {{ number_format($count) }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>

                                            <div class="max-h-64 overflow-y-auto">
                                                <table class="skydash-table">
                                                    <thead class="skydash-thead">
                                                        <tr>
                                                            <th scope="col" class="text-start">Code</th>
                                                            <th scope="col" class="text-start">Reason</th>
                                                            <th scope="col" class="text-start">Detail</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="skydash-tbody">
                                                        @foreach ($s['skipped_rows'] as $r)
                                                            <tr>
                                                                <td class="font-mono text-xs">{{ $r['key'] }}</td>
                                                                <td class="text-xs">{{ $r['kind'] }}</td>
                                                                <td class="skydash-td--wrap text-xs">{{ $r['detail'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @if ($s['skipped'] > count($s['skipped_rows']))
                                                    <p class="mt-1 text-xs text-gray-500">First {{ count($s['skipped_rows']) }} of {{ number_format($s['skipped']) }} shown.</p>
                                                @endif
                                            </div>
                                        @endif

                                        @if (! empty($s['flag_kinds']))
                                            <div>
                                                <h4 class="font-medium text-gray-800 dark:text-neutral-200">Included, but check</h4>
                                                <ul class="mt-1 list-inside list-disc text-gray-700 dark:text-neutral-300">
                                                    @foreach ($s['flag_kinds'] as $kind => $count)
                                                        <li>{{ $kind }}: {{ number_format($count) }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>

                                            <div class="max-h-64 overflow-y-auto">
                                                <table class="skydash-table">
                                                    <thead class="skydash-thead">
                                                        <tr>
                                                            <th scope="col" class="text-start">Code</th>
                                                            <th scope="col" class="text-start">What to check</th>
                                                            <th scope="col" class="text-start">Detail</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="skydash-tbody">
                                                        @foreach ($s['flag_rows'] as $r)
                                                            <tr>
                                                                <td class="font-mono text-xs">{{ $r['key'] }}</td>
                                                                <td class="text-xs">{{ $r['kind'] }}</td>
                                                                <td class="skydash-td--wrap text-xs">{{ $r['detail'] }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif

                                        @if ($s['changes'])
                                            <div class="max-h-80 overflow-y-auto">
                                                <table class="skydash-table">
                                                    <thead class="skydash-thead">
                                                        <tr>
                                                            <th scope="col" class="text-start">Code</th>
                                                            <th scope="col" class="text-start">Change</th>
                                                            <th scope="col" class="text-start">Values</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="skydash-tbody">
                                                        @foreach ($s['changes'] as $c)
                                                            <tr>
                                                                <td class="font-mono text-xs">{{ $c['key'] }}</td>
                                                                <td class="text-xs">{{ ['new' => 'New', 'updated' => 'Updated', 'remove' => 'Remove'][$c['action']] ?? $c['action'] }}</td>
                                                                <td class="skydash-td--wrap text-xs">
                                                                    @foreach ($c['fields'] as $field => $value)
                                                                        <div>
                                                                            <span class="text-gray-500 dark:text-neutral-400">{{ $field }}:</span>
                                                                            @if (is_array($value))
                                                                                <span class="line-through">{{ $value['from'] ?? '—' }}</span> → {{ $value['to'] ?? '—' }}
                                                                            @else
                                                                                {{ $value ?? '—' }}
                                                                            @endif
                                                                        </div>
                                                                    @endforeach
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                @php($changeTotal = $s['new'] + $s['updated'] + ($s['removed'] ?? 0))
                                                @if ($changeTotal > count($s['changes']))
                                                    <p class="mt-1 text-xs text-gray-500">First {{ count($s['changes']) }} of {{ number_format($changeTotal) }} shown.</p>
                                                @endif
                                            </div>
                                        @elseif (! $s['skip_kinds'] && empty($s['flag_kinds']) && ! $s['note'])
                                            <p class="text-gray-500 dark:text-neutral-400">Nothing to change.</p>
                                        @endif
                                    </div>
                                </details>
                            @endforeach
                        </div>

                        <p class="mt-4 text-xs text-gray-500 dark:text-neutral-400">
                            The preview never changes SP3 — only the Apply buttons above do.
                        </p>
                    @endif
                </div>
            </div>
        @endif

        {{-- ==================== History ==================== --}}
        @if ($this->recentRuns->isNotEmpty())
            <div class="skydash-card overflow-hidden">
                <div class="skydash-card-head">
                    <h3 class="skydash-card-title text-lg">Recent runs</h3>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="skydash-table">
                        <thead class="skydash-thead">
                            <tr>
                                <th scope="col" class="text-start">Run</th>
                                <th scope="col" class="text-start">Session</th>
                                <th scope="col" class="text-start">Status</th>
                                <th scope="col" class="text-start">By</th>
                                <th scope="col" class="text-start">When</th>
                                <th scope="col" class="text-end"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="skydash-tbody">
                            @foreach ($this->recentRuns as $r)
                                <tr wire:key="run-{{ $r->id }}">
                                    <td class="text-sm">#{{ $r->id }}</td>
                                    <td class="text-sm">{{ $r->session_code }}</td>
                                    <td class="text-sm">{{ ucfirst($r->status) }}</td>
                                    <td class="text-sm">{{ $r->user->name ?? '—' }}</td>
                                    <td class="text-sm">{{ $r->created_at?->format('d M Y, h:i A') }}</td>
                                    <td class="text-end">
                                        @if ($r->id !== $runId)
                                            <button type="button" wire:click="showRun({{ $r->id }})" class="skydash-btn skydash-btn-secondary">View</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </div>
</div>
</div>
