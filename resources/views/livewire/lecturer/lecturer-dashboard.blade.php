{{--
    Lecturer dashboard. One block per active session, shaped by its phase:
    pending (not opened yet) / open / closed — see LecturerDashboard.
    Flux free components only (no Flux Pro).

    wire:poll.60s.visible: re-renders every minute while the tab is visible, so
    admin opening/closing evaluation and new responses show up without a reload.
--}}
<div wire:poll.60s.visible class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- Header --}}
    <div class="mb-6">
        <flux:heading size="xl" level="1" class="font-serif">Welcome, {{ $lecturerName }}</flux:heading>
        <flux:text class="mt-1">
            {{ $me->department?->name ?? 'No department yet' }}{{ $me->faculty ? ' · ' . $me->faculty->faculty_name : '' }}
        </flux:text>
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
            <span class="text-base font-normal text-zinc-500 dark:text-zinc-400">You have no courses in a currently active academic session.</span>
        </x-stat-card>
    @endif

    @foreach ($sessions as $session)
        @php
            $banner = match ($session->phase) {
                'open'   => ['green', 'play-circle', 'Evaluation is open',
                             $session->results_released
                                 ? 'Students can evaluate you now. Numbers update every minute.'
                                 : 'Students can evaluate you now. Response counts update every minute; scores appear once the administrator releases results.'],
                'closed' => ['blue', 'check-circle', 'Evaluation is closed',
                             $session->results_released
                                 ? 'Results for this session. The administrator may reopen evaluation.'
                                 : 'Scores appear here once the administrator releases results.'],
                default  => ['zinc', 'clock', 'Evaluation has not opened yet',
                             $session->student_selection
                                 ? 'Students are choosing their lecturers; your courses appear below as they choose you.'
                                 : 'Check that the courses below are yours. Contact the administrator if one is missing or wrong.'],
            };
            $dept = $session->department;
        @endphp

        <section class="mb-10" wire:key="session-{{ $session->academic_sessions_id }}">

            {{-- Phase banner: one sentence, one action. --}}
            <flux:callout :color="$banner[0]" :icon="$banner[1]">
                <flux:callout.heading>{{ $banner[2] }}</flux:callout.heading>
                <flux:callout.text>
                    Semester {{ $session->term }}, {{ $session->academic_year }} · {{ $session->programme_type ?? 'Uncategorised' }}
                    — {{ $banner[3] }}
                </flux:callout.text>

                <x-slot name="actions">
                    <flux:button size="sm" :href="route('lecturer.teaching-assignment')" wire:navigate>All my courses</flux:button>
                </x-slot>
            </flux:callout>

            {{-- Wrong course? (audit F2). Students choose their own lecturers and
                 CLiC does not say who teaches which group, so a course can be
                 listed by mistake. Nothing is blocked; the lecturer is the one
                 who knows, so ask them to tell the admin. Skipped for a pending
                 non-selection session: its phase banner already says this. --}}
            @if ($session->courses->isNotEmpty() && ! ($session->phase === 'pending' && ! $session->student_selection))
                <flux:callout  color="sky" icon="information-circle" class="mt-4">
                    <flux:callout.heading>Is a course below not yours?</flux:callout.heading>
                    <flux:callout.text>
                        Students choose their own lecturers, so a course can be listed under your name by mistake.
                        If you do not teach one of the courses below, click <strong>Not my course</strong> next to it,
                        then let the administrator know by email or message so it is reviewed before results are
                        released.
                    </flux:callout.text>

                    <x-slot name="actions">
                        <flux:button size="sm" :href="route('lecturer.help.contact')" wire:navigate>Contact the administrator</flux:button>
                    </x-slot>
                </flux:callout>
            @endif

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
                            {{ number_format($session->my_average, 2) }}<span class="text-base font-medium text-zinc-500 dark:text-zinc-400">/60</span>
                        @else
                            —
                        @endif
                        <x-slot:hint>
                            @if (! $session->results_released)
                                Results not released yet
                            @elseif ($session->my_average === null)
                                No responses yet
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
                            {{ number_format($dept['average'], 2) }}<span class="text-base font-medium text-zinc-500 dark:text-zinc-400">/60</span>
                        @else
                            —
                        @endif
                        <x-slot:hint>
                            @if (! $session->results_released)
                                Results not released yet
                            @elseif (! $dept)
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
            <flux:card class="mt-4 overflow-hidden p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-5 py-3.5 dark:border-white/10">
                    <flux:heading size="lg" level="2">My courses</flux:heading>
                    @if ($session->phase !== 'pending' && ! $session->results_released)
                        <flux:text size="sm">Scores hidden until results are released</flux:text>
                    @endif
                </div>

                @if ($session->courses->isEmpty() && $session->student_selection)
                    <flux:text class="px-5 py-6">
                        No students have chosen you yet. This semester students choose their own lecturers for each
                        course, so a course appears here as soon as one of your students chooses you.
                    </flux:text>
                @elseif ($session->courses->isEmpty())
                    <flux:text class="px-5 py-6">
                        No students are paired with you for this session yet. This usually means the enrolment data
                        has not been imported. Contact the administrator if this seems incorrect.
                    </flux:text>
                @else
                    <ul class="divide-y divide-zinc-200 dark:divide-white/10">
                        @foreach ($session->courses as $row)
                            <li wire:key="course-{{ $session->academic_sessions_id }}-{{ $row->course_id }}"
                                class="flex flex-wrap items-center gap-x-6 gap-y-3 px-5 py-4 transition hover:bg-brand-50/60 dark:hover:bg-white/[0.03]">

                                {{-- Course --}}
                                <div class="w-full min-w-0 sm:w-64 sm:shrink-0">
                                    <flux:heading>{{ $row->course_code }}</flux:heading>
                                    <flux:text size="sm" class="truncate" title="{{ $row->course_name }}">{{ $row->course_name }}</flux:text>

                                    {{-- Not my course (audit F2 B): only courses students added this lecturer to.
                                         The server re-checks the course is theirs on every call. --}}
                                    @if ($row->reported)
                                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                                            <flux:badge size="sm" color="amber">Reported · waiting for the administrator</flux:badge>
                                            <flux:button size="xs" variant="ghost"
                                                wire:click="withdrawReport({{ $row->course_id }}, {{ $session->academic_sessions_id }})">
                                                Withdraw
                                            </flux:button>
                                        </div>
                                    @elseif ($row->reportable)
                                        <flux:button size="xs" variant="ghost" icon="flag" class="-ms-2 mt-2"
                                            wire:click="confirmReport({{ $row->course_id }}, {{ $session->academic_sessions_id }})">
                                            Not my course
                                        </flux:button>
                                    @endif
                                </div>

                                @if ($session->phase === 'pending')
                                    <flux:text class="flex-1">{{ number_format($row->students) }} students</flux:text>
                                @else
                                    {{--
                                        Response progress (no target — plain count). A plain bar, not
                                        flux:progress: that one only reads its value on page load, and this
                                        page re-renders every minute (wire:poll). Styled to match.
                                    --}}
                                    <div class="min-w-40 flex-1">
                                        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-white/10" role="progressbar"
                                             aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, $row->rate) }}"
                                             aria-label="{{ $row->course_code }} response rate">
                                            <div class="h-full rounded-full bg-[var(--color-accent)] transition-[width] duration-300"
                                                 style="width: {{ min(100, $row->rate) }}%"></div>
                                        </div>
                                        <flux:text size="sm" class="mt-1.5">
                                            <span class="font-semibold text-zinc-800 dark:text-white">{{ $row->rate }}%</span>
                                            · {{ number_format($row->completed) }} / {{ number_format($row->expected) }} students evaluated
                                        </flux:text>
                                    </div>

                                    {{-- Score --}}
                                    <div class="w-36 shrink-0 text-right">
                                        @if (! $session->results_released)
                                            <flux:text size="sm">Not released yet</flux:text>
                                        @elseif ($row->show_score)
                                            <p class="text-sm font-semibold tabular-nums text-zinc-800 dark:text-white">
                                                {{ number_format($row->normalized, 2) }}<span class="text-xs font-normal text-zinc-500 dark:text-zinc-400">/60</span>
                                            </p>
                                            <x-band-pill :score="$row->normalized" class="mt-1" />
                                        @else
                                            <x-band-pill :score="null" />
                                        @endif
                                    </div>
                                @endif

                                <flux:button variant="primary" size="sm" class="shrink-0"
                                    :href="route('lecturer.subjectscore', [$row->course_id, $session->academic_sessions_id])"
                                    wire:navigate>View results</flux:button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </flux:card>
        </section>
    @endforeach

    {{-- Department: slim card at the bottom once it is set. --}}
    @unless ($needsDepartment)
        @include('livewire.lecturer.partials.department-card')
    @endunless

    {{-- ===================================================== Not my course --}}
    <flux:modal name="report-course" class="w-full max-w-md">
        @if ($reportCourse)
            <div class="space-y-5">
                <div>
                    <flux:heading size="lg">Report: not my course?</flux:heading>
                    <flux:text class="mt-2">
                        <strong>{{ $reportCourse->course_code }}</strong> {{ $reportCourse->course_name }}
                    </flux:text>
                    <flux:text class="mt-2">
                        The administrator will review it. If they agree, you are removed from this course and every
                        evaluation students gave you for it is deleted. Those students can then choose their real
                        lecturer while evaluation is open. You can withdraw the report until then.
                    </flux:text>
                </div>

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button variant="primary" wire:click="submitReport">Report it</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>
