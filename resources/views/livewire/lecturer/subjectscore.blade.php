<div>
    {{-- ============ HEADER ============ --}}
    <div class="mb-3 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-line bg-white px-[18px] py-4 dark:border-neutral-800 dark:bg-neutral-900">
        <div>
            <h1 class="font-serif text-[22px] font-semibold leading-7 text-ink dark:text-white">Evaluation Results</h1>
            <p class="mt-0.5 text-[13.5px] text-muted">
                {{ $subjectInfo->course_code ?? '' }} &middot; {{ $subjectInfo->course_name ?? 'Course' }}
            </p>
            <p class="text-[13.5px] text-muted">
                {{ $semesterInfo ? "Semester {$semesterInfo->term}, {$semesterInfo->academic_year}" : 'No current semester' }}
            </p>
        </div>

        {{-- The button follows $exportStatus (the queued job), not wire:loading:
             exportToPdf() only queues, so it returns in milliseconds.
             Hidden while results are not released (the server refuses anyway). --}}
        @unless ($resultsHidden)
        <button type="button" wire:click="exportToPdf"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60"
            @disabled($exportStatus === 'queued')>
            <svg @class(['size-4 animate-spin', 'hidden' => $exportStatus !== 'queued']) viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span>{{ $exportStatus === 'queued' ? 'Generating…' : 'Export report' }}</span>
        </button>
        @endunless
    </div>

    @if ($resultsHidden)
        <flux:callout color="zinc" icon="eye-slash">
            <flux:callout.heading>Results have not been released yet</flux:callout.heading>
            <flux:callout.text>
                Scores for this session have not been released yet. They appear here once the administrator
                releases them, usually after evaluation closes.
                So far {{ number_format($overallStats['total_students'] ?? 0) }}
                of {{ number_format($overallStats['enrolled_students'] ?? 0) }} students have responded.
            </flux:callout.text>
        </flux:callout>
    @else
        @include('partials.evaluation-report-body')
    @endif
</div>


@script
<script>
    @include('partials.questions-chart-js')
</script>
@endscript
