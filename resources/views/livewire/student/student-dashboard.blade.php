<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Student dashboard. Flux free components only (no Flux Pro). --}}

    {{-- ============ WELCOME ============ --}}
    <div class="mb-6">
        <flux:heading size="xl" level="1" class="font-serif">Welcome, {{ $studentName }}</flux:heading>
        <flux:text class="mt-1">Your enrolled courses and evaluation progress</flux:text>
    </div>

    {{-- ============ STATUS STRIP ============ --}}
    @if ($currentAcademicSession)
        @php
            // Counted per course (StudentCourseProgress), same as Courses to Evaluate.
            $allDone = $enrolledSubjects > 0 && $coursesDone === $enrolledSubjects;
        @endphp

        <flux:callout class="mb-3" :color="$allDone ? 'green' : 'amber'" :icon="$allDone ? 'check-circle' : 'clock'">
            <flux:callout.heading>
                @if ($enrolledSubjects === 0)
                    No courses enrolled
                @elseif ($allDone)
                    All evaluations complete
                @elseif ($coursesToChoose > 0)
                    Choose lecturers for {{ $coursesToChoose }} {{ Str::plural('course', $coursesToChoose) }}
                @elseif ($coursesToEvaluate > 0)
                    {{ $coursesToEvaluate }} {{ Str::plural('course', $coursesToEvaluate) }} still to evaluate
                @else
                    Waiting for lecturers to be assigned
                @endif
            </flux:callout.heading>

            <flux:callout.text>
                Academic Session {{ $currentAcademicSession->term }} . {{ $currentAcademicSession->academic_year }}
                @if ($currentAcademicSession->end_date)
                    &middot; closes {{ \Carbon\Carbon::parse($currentAcademicSession->end_date)->format('j M Y') }}
                @endif
            </flux:callout.text>

            @if ($pendingCourses > 0)
                <x-slot name="actions">
                    <flux:button variant="primary" :href="route('student.evaluatelist')" wire:navigate>
                        {{ $coursesToChoose > 0 ? 'Choose lecturers' : 'Evaluate now' }}
                    </flux:button>
                </x-slot>
            @endif
        </flux:callout>
    @endif

    {{-- ============ KPIs ============ --}}
    <div class="mb-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @php
            $tiles = [
                ['Enrolled courses', number_format($enrolledSubjects), 'this semester'],
                ['Completed',        number_format($coursesDone), Str::plural('course', $coursesDone) . ' evaluated'],
                ['Pending',          number_format($pendingCourses), Str::plural('course', $pendingCourses) . ' still to do'],
                ['Progress',         $evaluationProgress . '%', 'of your courses'],
            ];
        @endphp

        @foreach ($tiles as [$label, $value, $note])
            <flux:card size="sm">
                <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">{{ $label }}</flux:text>
                <p class="mt-2.5 font-serif text-[28px] font-semibold leading-none text-zinc-800 sm:text-[32px] dark:text-white">{{ $value }}</p>
                <flux:text class="mt-2">{{ $note }}</flux:text>
            </flux:card>
        @endforeach
    </div>

    {{-- ============ PROGRESS ============ --}}
    <flux:card class="overflow-hidden p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-[18px] py-3.5 dark:border-white/10">
            <flux:heading size="lg" level="2" class="font-serif">Evaluation progress</flux:heading>
            @if ($enrolledSubjects > 0)
                <flux:text>{{ $coursesDone }} of {{ $enrolledSubjects }} {{ Str::plural('course', $enrolledSubjects) }}</flux:text>
            @endif
        </div>

        <div class="px-[18px] py-5">
            @if ($enrolledSubjects === 0)
                <div class="py-8 text-center">
                    <flux:icon.book-open class="mx-auto mb-3 size-12 text-zinc-300 dark:text-zinc-600" />
                    <flux:heading>No enrolled courses</flux:heading>
                    <flux:text class="mt-1">You are not enrolled in any courses for this semester.</flux:text>
                </div>
            @else
                <flux:progress value="{{ $evaluationProgress }}" :color="$evaluationProgress == 100 ? 'green' : null"
                    aria-label="Evaluation progress" />
                <flux:text class="mt-2">{{ $evaluationProgress }}% complete</flux:text>

                @php
                    // One row per course state; rows with 0 are hidden except Completed.
                    $rows = [
                        ['Completed',                    $coursesDone,       'bg-green-500', true],
                        ['Choose your lecturers',        $coursesToChoose,   'bg-amber-500', false],
                        ['To evaluate',                  $coursesToEvaluate, 'bg-amber-500', false],
                        ['Waiting for lecturers',        $coursesWaiting,    'bg-zinc-400',  false],
                    ];
                @endphp

                <div class="mt-5 space-y-2">
                    @foreach ($rows as [$label, $count, $dot, $always])
                        @if ($always || $count > 0)
                            <div class="flex items-center justify-between gap-3 rounded-lg bg-zinc-50 px-3.5 py-2.5 dark:bg-white/5">
                                <span class="flex items-center gap-2.5 text-sm text-zinc-800 dark:text-zinc-200">
                                    <span class="size-2 shrink-0 rounded-full {{ $dot }}"></span>
                                    {{ $label }}
                                </span>
                                <span class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">{{ $count }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                @if ($pendingCourses > 0)
                    <flux:callout class="mt-5" color="amber" icon="exclamation-triangle">
                        <flux:callout.heading>Action required</flux:callout.heading>
                        <flux:callout.text>
                            Your responses are anonymous and help improve teaching quality.
                            <flux:callout.link :href="route('student.evaluatelist')" wire:navigate>Start evaluating &rarr;</flux:callout.link>
                        </flux:callout.text>
                    </flux:callout>
                @endif
            @endif
        </div>
    </flux:card>
</div>
