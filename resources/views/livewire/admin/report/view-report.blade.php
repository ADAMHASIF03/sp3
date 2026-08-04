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

        <button type="button" wire:click="exportToPdf"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60"
            wire:loading.attr="disabled" wire:target="exportToPdf">
            <svg wire:loading wire:target="exportToPdf" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span wire:loading.remove wire:target="exportToPdf">Export report</span>
            <span wire:loading wire:target="exportToPdf">Generating…</span>
        </button>
    </div>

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
const bandColour = (v) =>
    v >= 4 ? '#2E7D46' : v >= 3 ? '#C9862B' : '#B03038';

const valueLabels = {
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        chart.getDatasetMeta(0).data.forEach((bar, i) => {
            const v = chart.data.datasets[0].data[i];
            if (v == null) return;
            ctx.save();
            ctx.fillStyle = bandColour(v);
            ctx.font = '600 11px "IBM Plex Sans", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(v.toFixed(1), bar.x, bar.y - 7);
            ctx.restore();
        });
    }
};

let questionsChartInstance = null;

const renderQuestionsChart = () => {
    const canvas = document.getElementById('questionsChart');
    if (!canvas) return;

    const data = @js($evaluationSummary);
    if (!data?.length) return;
    if (!data.some(d => Number(d.total_responses) > 0)) return;

    if (questionsChartInstance) questionsChartInstance.destroy();

    const scores = data.map(d => parseFloat(d.avg_score));
    const dark   = document.documentElement.classList.contains('dark');
    const text   = dark ? '#d4d4d4' : '#7A7A78';
    const grid   = dark ? 'rgba(255,255,255,0.08)' : 'rgba(17,24,39,0.07)';

    questionsChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        plugins: [valueLabels],
        data: {
            labels: data.map(d => `Q${d.order_no}`),
            datasets: [{
                data: scores,
                backgroundColor: scores.map(bandColour),
                borderWidth: 0,
                borderRadius: 3,
                maxBarThickness: 44,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { top: 20 } },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1C3557',
                    padding: 10,
                    displayColors: false,
                    callbacks: {
                        title: (c) => `Question ${data[c[0].dataIndex].order_no}`,
                        label: (c) => `Average ${c.parsed.y.toFixed(2)} / 5.00`,
                        afterLabel: (c) => `${data[c.dataIndex].total_responses} responses`,
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true, max: 5,
                    ticks: { stepSize: 1, color: text, font: { size: 11 } },
                    grid: { color: grid, drawTicks: false },
                    border: { display: false },
                },
                x: {
                    ticks: { color: text, font: { size: 11 } },
                    grid: { display: false },
                    border: { color: grid },
                }
            },
            animation: { duration: 500, easing: 'easeOutQuart' },
        }
    });
};

renderQuestionsChart();
</script>
@endscript
