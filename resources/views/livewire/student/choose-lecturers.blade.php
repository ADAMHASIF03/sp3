<div>
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <a href="{{ route('student.evaluatelist') }}" wire:navigate class="text-sm text-gray-600 underline hover:text-gray-800 dark:text-neutral-400">
        ← Back to courses
    </a>

    <div class="skydash-card mt-4">
        <div class="skydash-card-head">
            <p class="text-xs font-semibold uppercase tracking-[0.04em] text-gray-500 dark:text-neutral-400">{{ $this->course?->course_code }}</p>
            <h2 class="skydash-card-title text-xl">{{ $this->course?->course_name }}</h2>
            <p class="skydash-card-sub">
                Choose everyone who taught you this course this semester: lectures, tutorials and labs (up to {{ $max }}).
                Your feedback helps each lecturer improve their teaching.
            </p>
        </div>

        @unless ($canChange)
            <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-200" role="status">
                Choosing lecturers is closed for this semester.
            </p>
        @endunless

        {{-- ============ Your lecturers ============ --}}
        <section class="mt-6" aria-labelledby="chosen-heading">
            <div class="flex items-center justify-between">
                <h3 id="chosen-heading" class="text-sm font-semibold text-gray-800 dark:text-neutral-200">Your lecturers</h3>
                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-500/10 dark:bg-neutral-800 dark:text-neutral-300">{{ $this->chosen->count() }} of {{ $max }}</span>
            </div>

            @forelse ($this->chosen as $l)
                <div wire:key="chosen-{{ $l->lecturer_id }}" class="mt-2 flex items-center justify-between gap-3 rounded-lg border px-4 py-3" style="border-color: var(--skydash-row-border);">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-gray-800 dark:text-neutral-200">{{ $l->name }}</p>
                        {{-- $l->source (pool/search) is admin metadata: never shown to the student. --}}
                        <p class="text-xs text-gray-500 dark:text-neutral-400">
                            {{ $l->faculty_name ?: ($l->faculty_code ?? '') }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($l->evaluated)
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/20 dark:text-emerald-300">Evaluated</span>
                        @else
                            @if ($canChange)
                                <a href="{{ route('student.addevaluation', ['course_id' => $courseId, 'academic_sessions_id' => $sessionId, 'lecturer_id' => $l->lecturer_id]) }}"
                                   wire:navigate class="skydash-btn skydash-btn-primary">Evaluate</a>
                                <button type="button" wire:click="remove({{ $l->lecturer_id }})"
                                        wire:loading.attr="disabled"
                                        class="skydash-btn skydash-btn-secondary"
                                        aria-label="Remove {{ $l->name }}">Remove</button>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <p class="mt-2 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-neutral-800 dark:text-neutral-400">
                    You have not chosen anyone yet.
                </p>
            @endforelse
        </section>

        @if ($canChange && $this->chosen->count() < $max)
            {{-- ============ Suggested lecturers (pool) ============ --}}
            <section class="mt-8" aria-labelledby="pool-heading">
                <h3 id="pool-heading" class="text-sm font-semibold text-gray-800 dark:text-neutral-200">Lecturers teaching this course</h3>

                @forelse ($this->pool as $l)
                    <div wire:key="pool-{{ $l->lecturer_id }}" class="mt-2 flex items-center justify-between gap-3 rounded-lg border px-4 py-3" style="border-color: var(--skydash-row-border);">
                        <div class="min-w-0">
                            <p class="truncate text-sm text-gray-800 dark:text-neutral-200">{{ $l->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-neutral-400">{{ $l->faculty_name ?: ($l->faculty_code ?? '') }}</p>
                        </div>
                        <button type="button" wire:click="add({{ $l->lecturer_id }})" wire:loading.attr="disabled"
                                class="skydash-btn skydash-btn-primary" aria-label="Choose {{ $l->name }}">Choose</button>
                    </div>
                @empty
                    {{-- An empty pool here usually means "all chosen", not "none exist" — say which. --}}
                    <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400">
                        @if ($poolUsedUp)
                            You have chosen everyone listed for this course. If someone else taught you, search below.
                        @else
                            No suggestions for this course. Use the search below.
                        @endif
                    </p>
                @endforelse
            </section>

            {{-- ============ My lecturer isn't listed ============ --}}
            <section class="mt-8" aria-labelledby="search-heading">
                <h3 id="search-heading" class="text-sm font-semibold text-gray-800 dark:text-neutral-200">My lecturer isn't listed</h3>
                <label for="lecturer-search" class="mt-1 block text-xs text-gray-600 dark:text-neutral-400">
                    Search this semester's lecturers by name (at least 3 letters).
                </label>

                {{-- .live: results must follow the typing; debounced so it is one request per pause, not per key. --}}
                <input id="lecturer-search" type="search" autocomplete="off"
                       wire:model.live.debounce.400ms="search"
                       maxlength="60" class="skydash-input mt-2 w-full" placeholder="e.g. Aminah">

                @if (mb_strlen(trim($search)) >= 3)
                    @forelse ($this->results as $l)
                        <div wire:key="found-{{ $l->lecturer_id }}" class="mt-2 flex items-center justify-between gap-3 rounded-lg border px-4 py-3" style="border-color: var(--skydash-row-border);">
                            <div class="min-w-0">
                                <p class="truncate text-sm text-gray-800 dark:text-neutral-200">{{ $l->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-neutral-400">{{ $l->faculty_name ?: ($l->faculty_code ?? '') }}</p>
                            </div>
                            <button type="button" wire:click="add({{ $l->lecturer_id }})" wire:loading.attr="disabled"
                                    class="skydash-btn skydash-btn-secondary" aria-label="Choose {{ $l->name }}">Choose</button>
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400" role="status">
                            No lecturer found. Check the spelling, or contact your faculty office.
                        </p>
                    @endforelse
                @endif
            </section>
        @elseif ($canChange)
            <p class="mt-6 rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:bg-neutral-800 dark:text-neutral-400" role="status">
                You have chosen the maximum of {{ $max }} {{ Str::plural('lecturer', $max) }}. Remove one to choose someone else.
            </p>
        @endif
    </div>
</div>
</div>
