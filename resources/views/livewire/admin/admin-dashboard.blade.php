<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- ============ WELCOME ============ --}}
    <div class="mb-6">
        <h1 class="font-serif text-[26px] font-semibold leading-[34px] text-ink dark:text-white">
            Welcome, {{ $userName }}
        </h1>
        <p class="mt-1 text-[13.5px] leading-5 text-muted">
            Overview of the lecturer evaluation system
        </p>
    </div>

    {{-- ============ ACCOUNTS + RECORDS ============ --}}
    <div class="mb-8 grid grid-cols-1 gap-3 lg:grid-cols-2">

        {{-- Activation --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach (['lecturers' => 'Lecturer accounts', 'students' => 'Student accounts'] as $key => $label)
                @php $a = $activation[$key]; @endphp
                <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-baseline justify-between gap-2">
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">{{ $label }}</p>
                        <span class="text-[13.5px] font-medium text-ink dark:text-neutral-200">{{ $a['rate'] }}%</span>
                    </div>
                    <p class="mt-2.5 font-serif text-[28px] font-semibold leading-none text-ink dark:text-white">
                        {{ number_format($a['activated']) }}<span class="text-[18px] text-muted"> / {{ number_format($a['total']) }}</span>
                    </p>
                    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-canvas">
                        <div class="h-full rounded-full bg-brand-800" style="width: {{ $a['rate'] }}%"></div>
                    </div>
                    <p class="mt-2 text-[13.5px] text-muted">activated</p>
                </div>
            @endforeach
        </div>

        {{-- Records --}}
        <div class="grid grid-cols-2 gap-3">
            @foreach ($inventory as $item)
                <a href="{{ $item['href'] }}" wire:navigate
                   class="group rounded-xl border border-line bg-white p-[18px] transition hover:border-brand-300 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">{{ $item['label'] }}</p>
                    <p class="mt-2 font-serif text-[24px] font-semibold leading-none text-ink group-hover:text-brand-800 dark:text-white">
                        {{ number_format($item['value']) }}
                    </p>
                </a>
            @endforeach
        </div>
    </div>

    {{-- ============ DEPARTMENT TAGGING ============ --}}
    @if ($tagging['untagged_teaching'] > 0 || $tagging['departments_no_hod'] > 0)
        <div class="mb-8 flex flex-wrap items-center gap-4 rounded-xl border border-warning/30 bg-warning-tint px-[18px] py-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-warning text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/>
                </svg>
            </span>
            <div class="flex-1">
                <p class="text-[15px] font-semibold text-ink">Department reports are incomplete</p>
                <p class="text-[13.5px] text-muted">
                    @if ($tagging['untagged_teaching'] > 0)
                        {{ $tagging['untagged_teaching'] }} lecturer(s) teaching this session have no department.
                    @endif
                    @if ($tagging['departments_no_hod'] > 0)
                        {{ $tagging['departments_no_hod'] }} department(s) have no HOD.
                    @endif
                    Tag lecturers before activating the next session — departments are saved at that point.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($tagging['untagged_teaching'] > 0)
                    <a href="{{ route('admin.lecturer.list', ['tagging' => 'untagged_teaching']) }}" wire:navigate
                       class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900">
                        Review lecturers
                    </a>
                @endif
                @if ($tagging['departments_no_hod'] > 0)
                    <a href="{{ route('admin.department.list') }}" wire:navigate
                       class="rounded-lg border border-line bg-white px-4 py-2 text-[13.5px] font-semibold text-ink transition hover:bg-canvas">
                        Appoint HODs
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- ============ SESSIONS ============ --}}
    @if ($sessions->isEmpty())
        <div class="mb-8 flex flex-wrap items-center gap-4 rounded-xl border border-warning/30 bg-warning-tint px-[18px] py-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-warning text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                </svg>
            </span>
            <div class="flex-1">
                <p class="text-[15px] font-semibold text-ink">No active academic session</p>
                <p class="text-[13.5px] text-muted">Evaluation is closed. Activate a session to start collecting responses.</p>
            </div>
            <a href="{{ route('admin.academic-session.list') }}" wire:navigate
               class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900">
                Manage sessions
            </a>
        </div>
    @endif

    @foreach ($sessions as $session)
        @php
            $tone = match ($session->state) {
                'overdue' => ['danger',  'Evaluation period is OVERDUE'],
                'closing' => ['warning', 'Evaluation period is CLOSING'],
                'unknown' => ['muted',   'Evaluation period — dates missing'],
                default   => ['success', 'Evaluation period is OPEN'],
            };
        @endphp

        <section class="mb-8">
            {{-- Status strip --}}
            <div class="flex flex-wrap items-center gap-x-8 gap-y-4 rounded-xl border border-{{ $tone[0] }}/30 bg-{{ $tone[0] }}-tint px-[18px] py-4">

                <div class="flex flex-1 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-{{ $tone[0] }} text-white">
                        @if ($session->state === 'overdue')
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            </svg>
                        @elseif ($session->state === 'closing')
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                            </svg>
                        @else
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                    </span>

                    <div>
                        <p class="text-[15px] font-semibold text-ink dark:text-white">{{ $tone[1] }}</p>
                        <p class="text-[13.5px] text-muted">
                            Semester {{ $session->term }}, {{ $session->academic_year }}
                            &middot; {{ $session->programme_type ?? 'Uncategorised' }}
                        </p>
                    </div>
                </div>

                @if ($session->end_date)
                    <div>
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Closes</p>
                        <p class="mt-0.5 text-[15px] font-medium text-ink dark:text-neutral-200">
                            {{ \Carbon\Carbon::parse($session->end_date)->format('j M Y') }}
                        </p>
                    </div>
                @endif

                @if ($session->days_left !== null)
                    <div>
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">
                            {{ $session->days_left < 0 ? 'Days overdue' : 'Days remaining' }}
                        </p>
                        <p class="mt-0.5 font-serif text-[20px] font-semibold leading-none text-ink dark:text-white">
                            {{ abs($session->days_left) }}
                        </p>
                    </div>
                @endif

                <a href="{{ route('admin.academic-session.list') }}" wire:navigate
                   class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900">
                    {{ $session->state === 'overdue' ? 'Deactivate' : 'Manage session' }}
                </a>
            </div>

            {{-- KPIs --}}
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Response rate</p>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-ink dark:text-white">
                        {{ $session->response_rate !== null ? $session->response_rate . '%' : '—' }}
                    </p>
                    @if ($session->expected > 0)
                        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-canvas">
                            <div class="h-full rounded-full bg-success" style="width: {{ $session->response_rate }}%"></div>
                        </div>
                        <p class="mt-2 text-[13.5px] text-muted">
                            {{ number_format($session->completed) }} of {{ number_format($session->expected) }} evaluations
                        </p>
                    @else
                        <p class="mt-3 text-[13.5px] text-muted">No enrolments recorded for this session</p>
                    @endif
                </div>

                <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Lecturers evaluated</p>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-ink dark:text-white">
                        {{ number_format($session->lecturers_evaluated) }}<span class="text-[20px] text-muted"> / {{ number_format($session->lecturers_assigned) }}</span>
                    </p>
                    <p class="mt-3 text-[13.5px] text-muted">
                        @if ($session->lecturers_assigned === 0)
                            No teaching assignments imported yet
                        @elseif ($session->lecturers_assigned > $session->lecturers_evaluated)
                            <span class="font-medium text-warning">{{ number_format($session->lecturers_assigned - $session->lecturers_evaluated) }} pending</span>
                        @else
                            All lecturers evaluated
                        @endif
                    </p>
                </div>
            </div>
        </section>
    @endforeach

    {{-- ============ FACULTY BREAKDOWN ============ --}}
    @foreach ($sessions as $session)
        @if ($session->faculty_rates->isNotEmpty())
            <div class="mb-3 rounded-xl border border-line bg-white dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-[18px] py-3.5 dark:border-neutral-800">
                    <div>
                        <h2 class="font-serif text-[20px] font-semibold leading-7 text-ink dark:text-white">
                            Response Rate Based On Faculty
                        </h2>
                        @if ($sessions->count() > 1)
                            <p class="text-[13.5px] text-muted">
                                Semester {{ $session->term }}, {{ $session->academic_year }}
                                &middot; {{ $session->programme_type }}
                            </p>
                        @endif
                    </div>
                    <span class="text-[13.5px] text-muted">target {{ $targetGood }}%</span>
                </div>

                <div class="divide-y divide-line px-[18px] dark:divide-neutral-800">
                    @foreach ($session->faculty_rates as $row)
                        @php
                            $bar = $row->rate >= $targetGood ? 'bg-success'
                                 : ($row->rate >= $targetFair ? 'bg-warning' : 'bg-danger');
                        @endphp
                        <div class="flex items-center gap-4 py-2.5">
                            <span class="w-48 shrink-0 text-[13.5px] leading-[1.35] text-ink sm:w-64 dark:text-neutral-200">
                                {{ $row->faculty_name }}
                            </span>
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-canvas">
                                <div class="h-full rounded-full {{ $bar }}" style="width: {{ $row->rate }}%"></div>
                            </div>
                            <span class="w-14 shrink-0 text-right text-[13.5px] font-medium text-ink dark:text-neutral-200">
                                {{ $row->rate }}%
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>
