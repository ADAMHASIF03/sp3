<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    <div class="mb-6">
        <h1 class="font-serif text-[26px] font-semibold leading-[34px] text-ink dark:text-white">
            Welcome, {{ $lecturerName }}
        </h1>
        <p class="mt-1 text-[13.5px] leading-5 text-muted">
            Your teaching assignments and evaluation progress
        </p>
    </div>

    {{-- ============ MY DEPARTMENT ============ --}}
    <div x-data="{ editing: @js($needsDepartment) }"
         class="mb-6 rounded-xl border px-[18px] py-4 {{ $needsDepartment ? 'border-warning/30 bg-warning-tint' : 'border-line bg-white dark:border-neutral-800 dark:bg-neutral-900' }}">

        <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
            <div class="flex flex-1 items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $needsDepartment ? 'bg-warning text-white' : 'bg-canvas text-muted' }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/>
                    </svg>
                </span>
                <div>
                    @if ($needsDepartment)
                        <p class="text-[15px] font-semibold text-ink">Sila pilih jabatan anda</p>
                        <p class="text-[13.5px] text-muted">Diperlukan sebelum anda boleh menggunakan halaman lain. Maklumat ini digunakan untuk laporan Ketua Jabatan.</p>
                    @else
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Jabatan saya</p>
                        <p class="text-[15px] font-semibold text-ink dark:text-white">{{ $me->department?->name ?? '—' }}</p>
                        <p class="text-[13.5px] text-muted">
                            {{ $me->faculty?->faculty_name ?? 'Tiada fakulti' }}
                            @if ($me->department_tagged_at)
                                &middot; dikemas kini {{ $me->department_tagged_at->format('d/m/Y') }}
                                {{ $me->department_tagged_by === 'admin' ? 'oleh pentadbir' : 'oleh anda' }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            @if (! $needsDepartment && ! $departmentBlocked && $departments->isNotEmpty())
                <button type="button" x-show="! editing" x-on:click="editing = true"
                    class="rounded-lg border border-line bg-white px-4 py-2 text-[13.5px] font-semibold text-ink transition hover:bg-canvas dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                    Tukar jabatan
                </button>
            @endif
        </div>

        @if (blank($me->faculty_id))
            <p class="mt-3 text-[13.5px] text-muted">Profil anda tiada fakulti. Sila hubungi pentadbir sistem.</p>
        @elseif ($departmentBlocked && ! $needsDepartment)
            <p class="mt-3 text-[13.5px] text-muted">{{ $departmentBlocked }}</p>
        @elseif ($departments->isEmpty())
            <p class="mt-3 text-[13.5px] text-muted">Tiada jabatan didaftarkan untuk fakulti anda. Sila hubungi pentadbir sistem.</p>
        @else
            <form wire:submit="saveDepartment" x-show="editing" x-cloak
                  class="mt-4 flex flex-wrap items-start gap-3 border-t border-line pt-4 dark:border-neutral-800">
                <div class="min-w-64 flex-1">
                    {{-- Deferred binding: value is only needed on submit. --}}
                    <select wire:model="departmentId" class="skydash-select text-sm" aria-label="Jabatan">
                        <option value="">— Pilih jabatan —</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->department_id }}">{{ $department->name }} ({{ $department->code }})</option>
                        @endforeach
                    </select>
                    @error('departmentId')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                    @unless ($needsDepartment)
                        <p class="mt-1 text-xs text-muted">Hanya mempengaruhi sesi semasa. Laporan sesi terdahulu kekal di bawah jabatan asal.</p>
                    @endunless
                </div>
                <div class="flex gap-2">
                    @unless ($needsDepartment)
                        <button type="button" x-on:click="editing = false"
                            class="rounded-lg border border-line bg-white px-4 py-2 text-[13.5px] font-semibold text-ink hover:bg-canvas dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            Batal
                        </button>
                    @endunless
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveDepartment"
                        class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveDepartment">Simpan</span>
                        <span wire:loading wire:target="saveDepartment">Menyimpan…</span>
                    </button>
                </div>
            </form>
        @endif
    </div>

    @if ($sessions->isEmpty())
        <div class="flex flex-wrap items-center gap-4 rounded-xl border border-line bg-white px-[18px] py-4 dark:border-neutral-800 dark:bg-neutral-900">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-canvas text-muted">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
            </span>
            <div>
                <p class="text-[15px] font-semibold text-ink dark:text-white">No active teaching assignments</p>
                <p class="text-[13.5px] text-muted">You have no courses in a currently active academic session.</p>
            </div>
        </div>
    @endif

    @foreach ($sessions as $session)
        @php
            $tone = match ($session->state) {
                'overdue' => ['bg-danger-tint border-danger/30',   'bg-danger',  'Evaluation period has CLOSED'],
                'closing' => ['bg-warning-tint border-warning/30', 'bg-warning', 'Evaluation period is CLOSING'],
                'unknown' => ['bg-canvas border-line',             'bg-muted',   'Evaluation period — dates missing'],
                default   => ['bg-success-tint border-success/30', 'bg-success', 'Evaluation period is OPEN'],
            };
        @endphp

        <section class="mb-8">
            {{-- Status strip --}}
            <div class="flex flex-wrap items-center gap-x-8 gap-y-4 rounded-xl border {{ $tone[0] }} px-[18px] py-4">
                <div class="flex flex-1 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $tone[1] }} text-white">
                        @if ($session->state === 'overdue')
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/>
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
                        <p class="text-[15px] font-semibold text-ink dark:text-white">{{ $tone[2] }}</p>
                        <p class="text-[13.5px] text-muted">
                            Semester {{ $session->term }}, {{ $session->academic_year }}
                            &middot; {{ $session->programme_type ?? 'Uncategorised' }}
                        </p>
                    </div>
                </div>

                @if ($session->total_weeks)
                    <div>
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Teaching week</p>
                        <p class="mt-0.5 font-serif text-[20px] font-semibold leading-none text-ink dark:text-white">
                            {{ $session->current_week }}<span class="text-[14px] font-normal text-muted"> / {{ $session->total_weeks }}</span>
                        </p>
                    </div>
                @endif

                @if ($session->days_left !== null && $session->days_left >= 0)
                    <div>
                        <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Days remaining</p>
                        <p class="mt-0.5 font-serif text-[20px] font-semibold leading-none text-ink dark:text-white">
                            {{ $session->days_left }}
                        </p>
                    </div>
                @endif

                <a href="{{ route('lecturer.teaching-assignment') }}" wire:navigate
                   class="rounded-lg bg-brand-800 px-4 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900">
                    My courses
                </a>
            </div>

            {{-- KPIs --}}
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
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
                        <p class="mt-3 text-[13.5px] text-muted">No students enrolled yet</p>
                    @endif
                </div>

                <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Courses teaching</p>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-ink dark:text-white">
                        {{ number_format($session->course_count) }}
                    </p>
                    <p class="mt-3 text-[13.5px] text-muted">this session</p>
                </div>
                @if ($session->course_count === 0)
                <div class="rounded-xl border border-line bg-white p-[18px] sm:col-span-3 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-[13.5px] text-muted">
                        No students are assigned to you for this session yet. This usually means
                        the enrolment data has not been imported. Contact the administrator if
                        this seems incorrect.
                    </p>
                </div>
                @endif

                <div class="rounded-xl border border-line bg-white p-[18px] dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Students</p>
                    <p class="mt-2.5 font-serif text-[32px] font-semibold leading-none text-ink dark:text-white">
                        {{ number_format($session->students) }}
                    </p>
                    <p class="mt-3 text-[13.5px] text-muted">enrolled across your courses</p>
                </div>
            </div>
        </section>
    @endforeach

    {{-- Per-course breakdown --}}
    @foreach ($sessions as $session)
        @if ($session->courses->isNotEmpty())
            <div class="mb-3 overflow-hidden rounded-xl border border-line bg-white dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-[18px] py-3.5 dark:border-neutral-800">
                    <div>
                        <h2 class="font-serif text-[20px] font-semibold leading-7 text-ink dark:text-white">
                            Response rate by course
                        </h2>
                        @if ($sessions->count() > 1)
                            <p class="text-[13.5px] text-muted">
                                Semester {{ $session->term }}, {{ $session->academic_year }}
                                &middot; {{ $session->programme_type }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="divide-y divide-line dark:divide-neutral-800">
                    @foreach ($session->courses as $row)
                        @php
                            $bar = $row->rate >= $targetGood ? 'bg-success'
                                 : ($row->rate >= $targetFair ? 'bg-warning' : 'bg-danger');
                            $showScore = $row->completed >= $minRespondents && $row->normalized !== null;
                        @endphp
                        <a href="{{ route('lecturer.subjectscore', [$row->course_id, $session->academic_sessions_id]) }}"
                           wire:navigate
                           class="flex flex-wrap items-center gap-4 px-[18px] py-3 transition hover:bg-canvas dark:hover:bg-neutral-800">
                            <div class="w-56 shrink-0">
                                <p class="text-[13.5px] font-medium leading-[1.35] text-ink dark:text-neutral-200">
                                    {{ $row->course_code }}
                                </p>
                                <p class="text-[13.5px] leading-[1.35] text-muted">{{ $row->course_name }}</p>
                            </div>

                            <div class="h-2 min-w-24 flex-1 overflow-hidden rounded-full bg-canvas">
                                <div class="h-full rounded-full {{ $bar }}" style="width: {{ $row->rate }}%"></div>
                            </div>

                            <span class="w-14 shrink-0 text-right text-[13.5px] font-medium text-ink dark:text-neutral-200">
                                {{ $row->rate }}%
                            </span>

                            <span class="w-24 shrink-0 text-right text-[13.5px] text-muted">
                                {{ number_format($row->completed) }} / {{ number_format($row->expected) }}
                            </span>

                            <span class="w-28 shrink-0 text-right text-[13.5px] text-muted">
                                @if ($showScore)
                                    Score {{ number_format($row->normalized, 1) }}
                                @else
                                    Score withheld
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</div>
