{{--
    Lecturer dashboard. One block per active session, shaped by its phase:
    pending (not opened yet) / open / closed — see LecturerDashboard.

    wire:poll.60s.visible: re-renders every minute while the tab is visible, so
    admin opening/closing evaluation and new responses show up without a reload.
--}}
<div wire:poll.60s.visible class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Welcome, {{ $lecturerName }}</h1>
        <p class="text-sm text-gray-600 dark:text-neutral-400">
            {{ $me->department?->name ?? 'No department yet' }}{{ $me->faculty ? ' · ' . $me->faculty->faculty_name : '' }}
        </p>
    </div>

    {{-- Missing department: blocking prompt first. --}}
    @if ($needsDepartment)
        <div class="mb-6">
            @include('livewire.lecturer.partials.department-card')
        </div>
    @endif

    @if ($sessions->isEmpty())
        <x-stat-card tone="muted" label="No active teaching assignments" class="mb-6">
            <x-slot:icon><flux:icon.academic-cap variant="mini" class="size-4" /></x-slot:icon>
            <span class="text-base font-normal text-[var(--color-muted)]">You have no courses in a currently active academic session.</span>
        </x-stat-card>
    @endif

    @foreach ($sessions as $session)
        @php
            $banner = match ($session->phase) {
                'open'   => ['border-success/30 bg-success-tint', 'bg-success', 'Evaluation is open',
                             'Students can evaluate you now. Numbers update every minute.'],
                'closed' => ['border-brand-200 bg-brand-50 dark:border-white/10 dark:bg-white/5', 'bg-brand-800', 'Evaluation is closed',
                             'Results for this session. The administrator may reopen evaluation.'],
                default  => ['border-line bg-white dark:border-white/10 dark:bg-[#0f172a]', 'bg-zinc-400', 'Evaluation has not opened yet',
                             $session->student_selection
                                 ? 'Students are choosing their lecturers; your courses appear below as they choose you.'
                                 : 'Check that the courses below are yours. Contact the administrator if one is missing or wrong.'],
            };
            $dept = $session->department;
        @endphp

        <section class="mb-10" wire:key="session-{{ $session->academic_sessions_id }}">

            {{-- Phase banner: one sentence, one action. --}}
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl border px-5 py-4 {{ $banner[0] }}">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-white {{ $banner[1] }}">
                    @if ($session->phase === 'open')
                        <flux:icon.play variant="mini" class="size-4" />
                    @elseif ($session->phase === 'closed')
                        <flux:icon.check variant="mini" class="size-4" />
                    @else
                        <flux:icon.clock variant="mini" class="size-4" />
                    @endif
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] font-semibold text-[var(--color-ink)]">{{ $banner[2] }}</p>
                    <p class="text-sm text-[var(--color-muted)]">
                        Semester {{ $session->term }}, {{ $session->academic_year }} · {{ $session->programme_type ?? 'Uncategorised' }}
                        — {{ $banner[3] }}
                    </p>
                </div>
                <a href="{{ route('lecturer.teaching-assignment') }}" wire:navigate
                   class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-brand-800 px-4 text-sm font-medium text-brand-800 transition hover:bg-brand-800 hover:text-white dark:border-brand-300 dark:text-brand-300 dark:hover:bg-brand-300 dark:hover:text-brand-900">
                    All my courses
                </a>
            </div>

            {{-- Stat cards — change with the phase. --}}
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @if ($session->phase === 'pending')
                    <x-stat-card label="Courses this session">
                        <x-slot:icon><flux:icon.book-open variant="mini" class="size-4" /></x-slot:icon>
                        {{ $session->course_count }}
                        <x-slot:hint>Evaluated by students once opened</x-slot:hint>
                    </x-stat-card>

                    <x-stat-card label="Students paired with you">
                        <x-slot:icon><flux:icon.users variant="mini" class="size-4" /></x-slot:icon>
                        {{ number_format($session->students) }}
                        <x-slot:hint>Across your courses</x-slot:hint>
                    </x-stat-card>
                @else
                    @php $live = $session->phase === 'open'; @endphp

                    {{-- My average — live while open, final once closed. --}}
                    <x-stat-card :tone="$session->my_average !== null ? \App\Support\EvaluationScoring::bandTone($session->my_average) : 'muted'" :label="$live ? 'My average · live' : 'My average'">
                        <x-slot:icon><flux:icon.chart-bar variant="mini" class="size-4" /></x-slot:icon>
                        @if ($session->my_average !== null)
                            {{ number_format($session->my_average, 2) }}<span class="text-base font-medium text-[var(--color-muted)]">/60</span>
                        @else
                            —
                        @endif
                        <x-slot:hint>
                            @if ($session->my_average === null)
                                Shown once a course has {{ $minRespondents }} respondents
                            @else
                                {{ \App\Support\EvaluationScoring::performanceBand($session->my_average) }}
                                @if ($session->vs_department !== null)
                                    · {{ $session->vs_department >= 0 ? '+' : '−' }}{{ number_format(abs($session->vs_department), 2) }} vs department
                                @endif
                                @if ($session->courses_scored < $session->course_count)
                                    · {{ $session->courses_scored }} of {{ $session->course_count }} courses
                                @endif
                            @endif
                        </x-slot:hint>
                    </x-stat-card>

                    {{-- Responses — a plain count, no target. --}}
                    <x-stat-card :label="$live ? 'Responses so far' : 'Final responses'">
                        <x-slot:icon><flux:icon.users variant="mini" class="size-4" /></x-slot:icon>
                        {{ $session->response_rate !== null ? $session->response_rate . '%' : '—' }}
                        <x-slot:hint>{{ number_format($session->completed) }} of {{ number_format($session->expected) }} students evaluated</x-slot:hint>
                    </x-stat-card>

                    {{-- Department average — same number the KJ sees; live. --}}
                    <x-stat-card :tone="$dept && $dept['visible'] ? \App\Support\EvaluationScoring::bandTone($dept['average']) : 'muted'" label="Department average">
                        <x-slot:icon><flux:icon.building-office-2 variant="mini" class="size-4" /></x-slot:icon>
                        @if ($dept && $dept['visible'])
                            {{ number_format($dept['average'], 2) }}<span class="text-base font-medium text-[var(--color-muted)]">/60</span>
                        @else
                            —
                        @endif
                        <x-slot:hint>
                            @if (! $dept)
                                Set your department to see this
                            @elseif ($dept['visible'])
                                {{ $dept['band'] }} · {{ $dept['name'] }}
                            @else
                                Shown once {{ $minDeptLecturers }}+ lecturers have scores
                            @endif
                        </x-slot:hint>
                    </x-stat-card>
                @endif
            </div>

            {{-- My courses --}}
            <div class="mt-4 overflow-hidden rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]">
                <div class="flex items-center justify-between gap-2 border-b border-[var(--skydash-row-border)] px-5 py-3.5">
                    <h2 class="text-base font-semibold text-[var(--color-ink)]">My courses</h2>
                    @if ($session->phase !== 'pending')
                        <span class="text-xs text-[var(--color-muted)]">Scores shown from {{ $minRespondents }} respondents</span>
                    @endif
                </div>

                @if ($session->courses->isEmpty() && $session->student_selection)
                    <p class="px-5 py-6 text-sm text-[var(--color-muted)]">
                        No students have chosen you yet. This semester students choose their own lecturers for each
                        course, so a course appears here as soon as one of your students chooses you.
                    </p>
                @elseif ($session->courses->isEmpty())
                    <p class="px-5 py-6 text-sm text-[var(--color-muted)]">
                        No students are paired with you for this session yet. This usually means the enrolment data
                        has not been imported. Contact the administrator if this seems incorrect.
                    </p>
                @else
                    <ul class="divide-y divide-[var(--skydash-row-border)]">
                        @foreach ($session->courses as $row)
                            <li wire:key="course-{{ $session->academic_sessions_id }}-{{ $row->course_id }}"
                                class="flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4">

                                {{-- Course --}}
                                <div class="w-full min-w-0 sm:w-64 sm:shrink-0">
                                    <p class="text-sm font-medium text-[var(--color-ink)]">{{ $row->course_code }}</p>
                                    <p class="truncate text-xs text-[var(--color-muted)]" title="{{ $row->course_name }}">{{ $row->course_name }}</p>
                                </div>

                                @if ($session->phase === 'pending')
                                    <p class="flex-1 text-sm text-[var(--color-muted)]">{{ number_format($row->students) }} students</p>
                                @else
                                    {{-- Response progress (no target — plain count) --}}
                                    <div class="min-w-40 flex-1">
                                        <div class="h-2 rounded-full bg-[var(--color-canvas)]">
                                            <div class="h-full rounded-full bg-brand-800 dark:bg-brand-300"
                                                 style="width: {{ min(100, $row->rate) }}%"></div>
                                        </div>
                                        <p class="mt-1.5 text-xs text-[var(--color-muted)]">
                                            <span class="font-semibold text-[var(--color-ink)]">{{ $row->rate }}%</span>
                                            · {{ number_format($row->completed) }} / {{ number_format($row->expected) }} students evaluated
                                        </p>
                                    </div>

                                    {{-- Score --}}
                                    <div class="w-36 shrink-0 text-right">
                                        @if ($row->show_score)
                                            <p class="text-sm font-semibold tabular-nums text-[var(--color-ink)]">
                                                {{ number_format($row->normalized, 2) }}<span class="text-xs font-normal text-[var(--color-muted)]">/60</span>
                                            </p>
                                            <x-band-pill :score="$row->normalized" class="mt-1" />
                                        @elseif ($row->completed > 0)
                                            <p class="text-xs text-[var(--color-muted)]">Score withheld</p>
                                            <p class="text-xs text-[var(--color-muted)]">until {{ $minRespondents }} respondents</p>
                                        @else
                                            <x-band-pill :score="null" />
                                        @endif
                                    </div>
                                @endif

                                <a href="{{ route('lecturer.subjectscore', [$row->course_id, $session->academic_sessions_id]) }}" wire:navigate
                                   class="inline-flex h-9 shrink-0 items-center rounded-lg bg-brand-800 px-3 text-sm font-medium text-white transition hover:bg-brand-900 dark:bg-brand-300 dark:text-brand-900 dark:hover:bg-brand-200">
                                    View results
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endforeach

    {{-- Department: slim card at the bottom once it is set. --}}
    @unless ($needsDepartment)
        @include('livewire.lecturer.partials.department-card')
    @endunless
</div>
