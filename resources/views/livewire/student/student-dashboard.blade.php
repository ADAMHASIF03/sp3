<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- ============ WELCOME ============ --}}
    <div class="mb-6">
        <h1 class="font-serif text-[26px] font-semibold leading-[34px] text-ink dark:text-white">
            Welcome, {{ $studentName }}
        </h1>
        <p class="mt-1 text-[13.5px] leading-5 text-muted">
            Your enrolled courses and evaluation progress
        </p>
    </div>

    {{-- ============ STATUS STRIP ============ --}}
    @if ($currentAcademicSession)
        @php
            $allDone = $enrolledSubjects > 0 && $pendingEvaluations === 0;
            $tone = $allDone
                ? ['bg-success-tint border-success/30', 'bg-success']
                : ['bg-warning-tint border-warning/30', 'bg-warning'];
        @endphp

        <div class="mb-3 flex flex-col gap-4 rounded-xl border {{ $tone[0] }} px-[18px] py-4 sm:flex-row sm:items-center sm:gap-6">
            <div class="flex flex-1 items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $tone[1] }} text-white">
                    @if ($allDone)
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                    @endif
                </span>

                <div>
                    <p class="text-[15px] font-semibold text-ink dark:text-black">
                        @if ($enrolledSubjects === 0)
                            No courses enrolled
                        @elseif ($allDone)
                            All evaluations complete
                        @else
                            {{ $pendingEvaluations }} {{ Str::plural('evaluation', $pendingEvaluations) }} pending
                        @endif
                    </p>
                    <p class="text-[13.5px] text-muted">
                        Semester {{ $currentAcademicSession->term }}, {{ $currentAcademicSession->academic_year }}
                        @if ($currentAcademicSession->end_date)
                            &middot; closes {{ \Carbon\Carbon::parse($currentAcademicSession->end_date)->format('j M Y') }}
                        @endif
                    </p>
                </div>
            </div>

            @if ($pendingEvaluations > 0)
                <a href="{{ route('student.evaluatelist') }}" wire:navigate
                   class="inline-flex w-full items-center justify-center rounded-lg bg-brand-800 px-4 py-2.5 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 sm:w-auto">
                    Evaluate now
                </a>
            @endif
        </div>
    @endif

    {{-- ============ KPIs ============ --}}
    <div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @php
            $tiles = [
                ['Enrolled courses', number_format($enrolledSubjects), 'this semester'],
                ['Completed',        number_format($evaluationsCompleted), 'evaluations submitted'],
                ['Pending',          number_format($pendingEvaluations), 'still to complete'],
                ['Progress',         $evaluationProgress . '%', 'overall completion'],
            ];
        @endphp

        @foreach ($tiles as [$label, $value, $note])
            <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">{{ $label }}</p>
                <p class="mt-2.5 font-serif text-[28px] font-semibold leading-none text-ink sm:text-[32px] dark:text-white">
                    {{ $value }}
                </p>
                <p class="mt-2 text-[13.5px] leading-[1.35] text-muted">{{ $note }}</p>
            </div>
        @endforeach
    </div>

    {{-- ============ PROGRESS ============ --}}
    <div class="rounded-xl border border-line bg-white dark:border-neutral-800 dark:bg-neutral-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-[18px] py-3.5 dark:border-neutral-800">
            <h2 class="font-serif text-[20px] font-semibold leading-7 text-ink dark:text-white">
                Evaluation progress
            </h2>
            @if ($enrolledSubjects > 0)
                <span class="text-[13.5px] text-muted">
                    {{ $evaluationsCompleted }} of {{ $enrolledSubjects }}
                </span>
            @endif
        </div>

        <div class="px-[18px] py-5">
            @if ($enrolledSubjects === 0)
                <div class="py-8 text-center">
                    <svg class="mx-auto mb-3 size-12 text-line" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C20.832 18.477 19.246 18 17.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <p class="text-[15px] font-semibold text-ink dark:text-white">No enrolled courses</p>
                    <p class="mt-1 text-[13.5px] text-muted">
                        You are not enrolled in any courses for this semester.
                    </p>
                </div>
            @else
                <div class="h-2 w-full overflow-hidden rounded-full bg-canvas dark:bg-neutral-800">
                    <div class="h-full rounded-full transition-all duration-300 {{ $evaluationProgress == 100 ? 'bg-success' : 'bg-brand-800' }}"
                         style="width: {{ $evaluationProgress }}%"></div>
                </div>
                <p class="mt-2 text-[13.5px] text-muted">{{ $evaluationProgress }}% complete</p>

                <div class="mt-5 space-y-2">
                    <div class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3.5 py-2.5 dark:bg-neutral-800">
                        <span class="flex items-center gap-2.5 text-[13.5px] text-ink dark:text-neutral-200">
                            <span class="size-2 shrink-0 rounded-full bg-success"></span>
                            Completed
                        </span>
                        <span class="text-[13.5px] font-semibold text-ink dark:text-neutral-200">{{ $evaluationsCompleted }}</span>
                    </div>

                    @if ($pendingEvaluations > 0)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3.5 py-2.5 dark:bg-neutral-800">
                            <span class="flex items-center gap-2.5 text-[13.5px] text-ink dark:text-neutral-200">
                                <span class="size-2 shrink-0 rounded-full bg-warning"></span>
                                Pending
                            </span>
                            <span class="text-[13.5px] font-semibold text-ink dark:text-neutral-200">{{ $pendingEvaluations }}</span>
                        </div>
                    @endif
                </div>

                @if ($pendingEvaluations > 0)
                    <div class="mt-5 flex items-start gap-3 rounded-lg border border-warning/30 bg-warning-tint px-3.5 py-3">
                        <svg class="mt-0.5 size-5 shrink-0 text-warning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        </svg>
                        <div>
                            <p class="text-[13.5px] font-semibold text-ink">Action required</p>
                            <p class="mt-0.5 text-[13.5px] leading-[1.4] text-muted">
                                Your responses are anonymous and help improve teaching quality.
                                <a href="{{ route('student.evaluatelist') }}" wire:navigate class="font-medium text-brand-800">Start evaluating &rarr;</a>
                            </p>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
