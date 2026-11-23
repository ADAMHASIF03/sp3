<div>
    {{-- Admin → Reports → one report. Same design as the lecturer's own
         report (SubjectScore); the body is the shared partial. The header adds
         who the report is for, since an admin opens any lecturer's report. --}}
    <div class="mb-3">
        <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.report.list')" wire:navigate>
            Back to reports
        </flux:button>
    </div>

    {{-- ============ HEADER ============ --}}
    <div class="mb-3 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-line bg-white px-[18px] py-4 dark:border-neutral-800 dark:bg-neutral-900">
        <div class="min-w-0">
            <h1 class="font-serif text-[22px] font-semibold leading-7 text-ink dark:text-white">Evaluation Results</h1>
            <p class="mt-0.5 text-[13.5px] text-muted">
                {{ $subjectInfo->course_code ?? '' }} &middot; {{ $subjectInfo->course_name ?? 'Course' }}
            </p>
            <p class="text-[13.5px] text-muted">
                @if ($semesterInfo)
                    Semester {{ $semesterInfo->term }} · {{ $semesterInfo->academic_year }}
                    @if ($semesterInfo->programme_type_name ?? null)
                        &middot; {{ $semesterInfo->programme_type_name }}
                    @endif
                @else
                    Session not found
                @endif
            </p>
            <p class="mt-2 flex flex-wrap items-center gap-x-2 text-[13.5px] text-muted">
                <flux:link :href="route('admin.lecturer.show', $lecturer_id)" wire:navigate class="font-semibold">
                    {{ $lecturer_name }}
                </flux:link>
                @if ($staff_number)
                    <span>&middot; Staff no. {{ $staff_number }}</span>
                @endif
                @if ($facultyName)
                    <span>&middot; {{ $facultyName }}</span>
                @endif
            </p>
        </div>

        {{-- The button follows $exportStatus (the queued job), not wire:loading:
             exportToPdf() only queues, so it returns in milliseconds. --}}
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

    @include('partials.evaluation-report-body')
</div>

@script
<script>
    @include('partials.questions-chart-js')
</script>
@endscript
