<div>
    {{-- ============ HEADER ============ --}}
    <div class="mb-3 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-line bg-white px-[18px] py-4 dark:border-neutral-800 dark:bg-neutral-900">
        <div>
					<h1 class="text-lg font-semibold text-gray-800 dark:text-neutral-200 sm:text-xl">Evaluation Results</h1>
                    <p class="text-sm font-medium text-gray-700 dark:text-neutral-300">
                        {{ $lecturer_name }}@if ($staff_number) ({{ $staff_number }})@endif
                    </p>
                    <p class="text-sm text-gray-600 dark:text-neutral-400">
                        {{ $subjectInfo->course_name ?? 'Subject' }} - {{ $subjectInfo->course_code ?? '' }}
                    </p>
					<p class="text-sm text-gray-600 dark:text-neutral-400">
                        {{ $semesterInfo ? "Term {$semesterInfo->term}, {$semesterInfo->academic_year}" : '— session not found' }}
                    </p>
				</div>

        {{-- exportToPdf() now only queues a job, so it returns in milliseconds.
             wire:loading would flash and vanish while the PDF is still rendering,
             so the button state follows $exportStatus, which tracks the job. --}}
        <button type="button" wire:click="exportToPdf"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60"
            @disabled($exportStatus === 'queued')>
            <svg @class(['size-4 animate-spin', 'hidden' => $exportStatus !== 'queued']) viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span>{{ $exportStatus === 'queued' ? 'Generating…' : 'Export report' }}</span>
        </button>
    </div>

    {{-- ============ EXPORT STATUS ============ --}}
    @if ($exportStatus === 'queued')
        {{-- wire:poll justification (CLAUDE.md): a background job has no other way
             to tell the component it finished. This block only renders while a
             render is in flight, so an idle report page makes no extra requests. --}}
        <div wire:poll.2s="checkExport"
            class="mb-3 flex items-center gap-2 rounded-xl border border-line bg-white px-[18px] py-3 text-[13.5px] text-gray-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300">
            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Laporan sedang dijana. Muat turun akan bermula secara automatik.
        </div>
    @elseif ($exportStatus === 'failed')
        <div class="mb-3 flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-[18px] py-3 text-[13.5px] text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
            <span>{{ $exportMessage }}</span>
            <button type="button" wire:click="dismissExport" class="shrink-0 font-semibold underline">Tutup</button>
        </div>
    @endif

    {{-- ============ OVERALL ============ --}}
    <div class="mb-3 rounded-xl bg-brand-800 px-[18px] py-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-serif text-[20px] font-semibold leading-7 text-white">Overall Performance</h2>

            @if (($overallStats['total_students'] ?? 0) === 0)
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-[13.5px] font-semibold text-white">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                    </svg>
                    No respondents yet
                </span>
            @else
                <div class="flex items-center gap-3">
                    <span class="text-[13.5px] text-brand-200">Performance level</span>
                    <span class="rounded-full bg-white px-3.5 py-1.5 text-[13.5px] font-semibold {{ $this->getPerformanceColor($overallStats['total_score'] ?? 0) }}">
                        {{ $this->getPerformanceBand() }}
                    </span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            @php
                $tiles = [
                    ['Total score',   number_format($overallStats['total_score'] ?? 0, 0), '/ 60', false],
                    ['Questions',     count($evaluationSummary), '', false],
                    ['Average score', number_format($overallStats['overall_average'] ?? 0, 2), '/ 5', true],
                    ['Respondents',   $overallStats['total_students'] ?? 0, '/ ' . ($overallStats['enrolled_students'] ?? 0), false],
                    ['Response rate', $this->getResponseRate() . '%', '', false],
                ];
            @endphp

            @foreach ($tiles as [$label, $value, $suffix, $gold])
                <div class="rounded-lg bg-white/10 px-3 py-2.5">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-brand-200">{{ $label }}</p>
                    <p class="mt-1 font-serif text-[26px] font-semibold leading-none {{ $gold ? 'text-gold-500' : 'text-white' }}">
                        {{ $value }}<span class="text-[15px] font-normal text-brand-200">{{ $suffix ? ' ' . $suffix : '' }}</span>
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ============ CHART ============ --}}
    <div class="mb-3 rounded-xl border border-line bg-white px-[18px] py-4 dark:border-neutral-800 dark:bg-neutral-900">
        <h3 class="font-serif text-[20px] font-semibold leading-7 text-ink dark:text-white">Questions Performance Overview</h3>
        <p class="text-[13.5px] text-muted">Average score for each evaluation question &middot; scale 1–5</p>

        @if (($overallStats['total_students'] ?? 0) === 0)
            <p class="py-12 text-center text-[13.5px] text-muted">
                No evaluations submitted yet — the chart will appear once students respond.
            </p>
        @else
            <div class="relative mt-4 h-64 sm:h-80">
                <canvas id="questionsChart"></canvas>
            </div>
        @endif
    </div>

    {{-- ============ QUESTION ANALYSIS ============ --}}
    <div class="overflow-hidden rounded-xl border border-line bg-white dark:border-neutral-800 dark:bg-neutral-900">
        <div class="border-b border-line px-[18px] py-3.5 dark:border-neutral-800">
            <h3 class="font-serif text-[20px] font-semibold leading-7 text-ink dark:text-white">Question-by-Question Analysis</h3>
        </div>

        @forelse ($this->sectionedQuestions() as $section)
            {{-- Section header --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-canvas px-[18px] py-2.5 dark:border-neutral-800 dark:bg-neutral-800">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[0.06em] text-brand-800 dark:text-brand-200">
                    {{ $section['label'] }}
                </p>
                <p class="text-[13.5px] text-muted">
                    Section average
                    <span class="ms-1 font-semibold {{ $this->getScoreColor($section['avg']) }}">{{ number_format($section['avg'], 2) }}</span>
                </p>
            </div>

            <div class="divide-y divide-line dark:divide-neutral-800">
                @foreach ($section['questions'] as $q)
                    @php
                        $lines = explode("\n", $q->question_text);
                        $pct   = ($q->avg_score / 5) * 100;
                    @endphp
                    <div class="flex flex-wrap items-start gap-x-6 gap-y-3 px-[18px] py-3.5">
                        <div class="flex min-w-64 flex-1 items-start gap-3">
                            <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-canvas text-xs font-semibold text-muted dark:bg-neutral-800">
                                {{ $q->order_no }}
                            </span>
                            <div>
                                <p class="text-[13.5px] leading-[1.45] text-ink dark:text-neutral-200">
                                    {{ preg_replace('/^\d+\.\s*/', '', trim($lines[0])) }}
                                </p>
                                @isset($lines[1])
                                    <p class="mt-0.5 text-[13.5px] leading-[1.45] text-muted">
                                        {{ preg_replace('/^\d+\.\s*/', '', trim($lines[1])) }}
                                    </p>
                                @endisset
                            </div>
                        </div>

                        <div class="flex w-full items-center gap-4 sm:w-auto sm:min-w-64">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas dark:bg-neutral-800">
                                <div class="h-full rounded-full {{ $this->getScoreBar($q->avg_score) }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <p class="w-20 shrink-0 text-right">
                                <span class="font-serif text-[18px] font-semibold {{ $this->getScoreColor($q->avg_score) }}">
                                    {{ number_format($q->avg_score, 2) }}
                                </span>
                                <span class="text-[13.5px] text-muted">/5</span>
                            </p>
                            <span class="w-20 shrink-0 text-right text-[13.5px] text-muted">
                                {{ $q->total_responses }} {{ Str::plural('response', $q->total_responses) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="py-12 text-center text-[13.5px] text-muted">
                There are no student evaluations for this course yet.
            </p>
        @endforelse
    </div>
</div>

@script
<script>
    // The queue job finished. Send the browser to the download route rather than
    // returning the file through Livewire — a multi-MB PDF must not ride along
    // inside a component update. ReportDownloadController re-checks ownership.
    $wire.on('report-export-ready', ({ url }) => {
        window.location.href = url;
    });

    @include('partials.questions-chart-js')
</script>
@endscript
