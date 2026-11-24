<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin dashboard. Flux free components only (no Flux Pro). --}}

    {{-- ============ WELCOME ============ --}}
    <div class="mb-6">
        <flux:heading size="xl" level="1" class="font-serif">Welcome, {{ $userName }}</flux:heading>
        <flux:text class="mt-1">Overview of the lecturer evaluation system</flux:text>
    </div>

    {{-- ============ ACCOUNTS + RECORDS ============ --}}
    <div class="mb-8 grid grid-cols-1 gap-3 lg:grid-cols-2">

        {{-- Activation --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach (['lecturers' => 'Lecturer accounts', 'students' => 'Student accounts'] as $key => $label)
                @php $a = $activation[$key]; @endphp
                <flux:card size="sm" wire:key="activation-{{ $key }}">
                    <div class="flex items-baseline justify-between gap-2">
                        <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">{{ $label }}</flux:text>
                        <flux:badge size="sm" color="zinc">{{ $a['rate'] }}%</flux:badge>
                    </div>
                    <p class="mt-2.5 font-serif text-[28px] font-semibold leading-none text-zinc-800 dark:text-white">
                        {{ number_format($a['activated']) }}<span class="text-[18px] text-zinc-400"> / {{ number_format($a['total']) }}</span>
                    </p>
                    <flux:progress class="mt-3" value="{{ $a['rate'] }}" aria-label="{{ $label }} activated" />
                    <flux:text size="sm" class="mt-2">activated</flux:text>
                </flux:card>
            @endforeach
        </div>

        {{-- Records --}}
        <div class="grid grid-cols-2 gap-3">
            @foreach ($inventory as $item)
                <a href="{{ $item['href'] }}" wire:navigate class="group block" wire:key="inventory-{{ $loop->index }}">
                    <flux:card size="sm" class="h-full transition group-hover:border-brand-300 group-hover:bg-brand-50/50 dark:group-hover:bg-white/[0.12]">
                        <div class="flex items-center justify-between gap-2">
                            <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">{{ $item['label'] }}</flux:text>
                            <flux:icon.arrow-up-right variant="micro" class="text-zinc-300 transition group-hover:text-[var(--color-accent-content)] dark:text-zinc-600" />
                        </div>
                        <p class="mt-2 font-serif text-[24px] font-semibold leading-none text-zinc-800 group-hover:text-[var(--color-accent-content)] dark:text-white">
                            {{ number_format($item['value']) }}
                        </p>
                    </flux:card>
                </a>
            @endforeach
        </div>
    </div>

    {{-- ============ DEPARTMENT TAGGING ============ --}}
    @if ($tagging['untagged_teaching'] > 0 || $tagging['departments_no_hod'] > 0)
        <flux:callout class="mb-8" color="amber" icon="building-office-2">
            <flux:callout.heading>Department reports are incomplete</flux:callout.heading>
            <flux:callout.text>
                @if ($tagging['untagged_teaching'] > 0)
                    {{ $tagging['untagged_teaching'] }} lecturer(s) teaching this session have no department.
                @endif
                @if ($tagging['departments_no_hod'] > 0)
                    {{ $tagging['departments_no_hod'] }} department(s) have no HOD.
                @endif
                Tag lecturers before activating the next session — departments are saved at that point.
            </flux:callout.text>

            <x-slot name="actions">
                @if ($tagging['untagged_teaching'] > 0)
                    <flux:button size="sm" variant="primary" :href="route('admin.lecturer.list', ['tagging' => 'untagged_teaching'])" wire:navigate>Review lecturers</flux:button>
                @endif
                @if ($tagging['departments_no_hod'] > 0)
                    <flux:button size="sm" :href="route('admin.department.list')" wire:navigate>Appoint HODs</flux:button>
                @endif
            </x-slot>
        </flux:callout>
    @endif

    {{-- ============ SESSIONS ============ --}}
    @if ($sessions->isEmpty())
        <flux:callout class="mb-8" color="amber" icon="exclamation-triangle">
            <flux:callout.heading>No active academic session</flux:callout.heading>
            <flux:callout.text>Evaluation is closed. Activate a session to start collecting responses.</flux:callout.text>

            <x-slot name="actions">
                <flux:button size="sm" variant="primary" :href="route('admin.academic-session.list')" wire:navigate>Manage sessions</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    @foreach ($sessions as $session)
        @php
            // [callout colour, icon, heading]
            $tone = match ($session->state) {
                'overdue' => ['red',   'exclamation-triangle', 'Evaluation period is OVERDUE'],
                'closing' => ['amber', 'clock',                'Evaluation period is CLOSING'],
                'unknown' => ['zinc',  'question-mark-circle', 'Evaluation period — dates missing'],
                default   => ['green', 'check-circle',         'Evaluation period is OPEN'],
            };
        @endphp

        <section class="mb-8" wire:key="session-{{ $session->academic_sessions_id ?? $loop->index }}">
            {{-- Status strip --}}
            <flux:callout :color="$tone[0]" :icon="$tone[1]">
                <flux:callout.heading>{{ $tone[2] }}</flux:callout.heading>
                <flux:callout.text>
                    Semester {{ $session->term }}, {{ $session->academic_year }}
                    &middot; {{ $session->programme_type ?? 'Uncategorised' }}
                </flux:callout.text>

                @if ($session->end_date || $session->days_left !== null)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($session->end_date)
                            <flux:badge size="sm" color="zinc" icon="calendar">
                                Closes {{ \Carbon\Carbon::parse($session->end_date)->format('j M Y') }}
                            </flux:badge>
                        @endif
                        @if ($session->days_left !== null)
                            <flux:badge size="sm" :color="$session->days_left < 0 ? 'red' : 'zinc'" icon="clock">
                                {{ abs($session->days_left) }} {{ $session->days_left < 0 ? 'days overdue' : 'days remaining' }}
                            </flux:badge>
                        @endif
                    </div>
                @endif

                <x-slot name="actions">
                    <flux:button size="sm" :variant="$session->state === 'overdue' ? 'danger' : 'primary'"
                        :href="route('admin.academic-session.list')" wire:navigate>
                        {{ $session->state === 'overdue' ? 'Deactivate' : 'Manage session' }}
                    </flux:button>
                </x-slot>
            </flux:callout>

            {{-- KPIs --}}
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <flux:card size="sm">
                    <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">Response rate</flux:text>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-zinc-800 dark:text-white">
                        {{ $session->response_rate !== null ? $session->response_rate . '%' : '—' }}
                    </p>
                    @if ($session->expected > 0)
                        <flux:progress class="mt-3" color="green" value="{{ $session->response_rate }}" aria-label="Response rate" />
                        <flux:text size="sm" class="mt-2">
                            {{ number_format($session->completed) }} of {{ number_format($session->expected) }} evaluations
                        </flux:text>
                    @else
                        <flux:text size="sm" class="mt-3">No enrolments recorded for this session</flux:text>
                    @endif
                </flux:card>

                <flux:card size="sm">
                    <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">Lecturers evaluated</flux:text>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-zinc-800 dark:text-white">
                        {{ number_format($session->lecturers_evaluated) }}<span class="text-[20px] text-zinc-400"> / {{ number_format($session->lecturers_assigned) }}</span>
                    </p>
                    <div class="mt-3">
                        @if ($session->lecturers_assigned === 0)
                            <flux:text size="sm">No teaching assignments imported yet</flux:text>
                        @elseif ($session->lecturers_assigned > $session->lecturers_evaluated)
                            <flux:badge size="sm" color="amber">{{ number_format($session->lecturers_assigned - $session->lecturers_evaluated) }} pending</flux:badge>
                        @else
                            <flux:badge size="sm" color="green" icon="check">All lecturers evaluated</flux:badge>
                        @endif
                    </div>
                </flux:card>
            </div>
        </section>
    @endforeach

    {{-- ============ FACULTY BREAKDOWN ============ --}}
    @foreach ($sessions as $session)
        @if ($session->faculty_rates->isNotEmpty())
            <flux:card class="mb-3 overflow-hidden p-0" wire:key="faculty-rates-{{ $session->academic_sessions_id ?? $loop->index }}">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 px-[18px] py-3.5 dark:border-white/10">
                    <div>
                        <flux:heading size="lg" level="2" class="font-serif">Response Rate Based On Faculty</flux:heading>
                        @if ($sessions->count() > 1)
                            <flux:text size="sm">
                                Semester {{ $session->term }}, {{ $session->academic_year }}
                                &middot; {{ $session->programme_type }}
                            </flux:text>
                        @endif
                    </div>
                    <flux:badge size="sm" color="zinc">target {{ $targetGood }}%</flux:badge>
                </div>

                <div class="divide-y divide-zinc-200 px-[18px] dark:divide-white/10">
                    @foreach ($session->faculty_rates as $row)
                        @php
                            // Green from the target, amber from the "fair" line, red below.
                            $color = $row->rate >= $targetGood ? 'green' : ($row->rate >= $targetFair ? 'amber' : 'red');
                        @endphp
                        <div class="flex items-center gap-4 py-2.5">
                            <span class="w-48 shrink-0 text-sm leading-[1.35] text-zinc-800 sm:w-64 dark:text-zinc-200">
                                {{ $row->faculty_name }}
                            </span>
                            <flux:progress class="flex-1" :color="$color" value="{{ $row->rate }}" aria-label="{{ $row->faculty_name }} response rate" />
                            <span class="w-14 shrink-0 text-right text-sm font-medium tabular-nums text-zinc-800 dark:text-zinc-200">
                                {{ $row->rate }}%
                            </span>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        @endif
    @endforeach
</div>
