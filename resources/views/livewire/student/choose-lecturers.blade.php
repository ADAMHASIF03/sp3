<div>
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Student → choose lecturers for one course. Flux free components only (no Flux Pro). --}}
    <flux:link :href="route('student.evaluatelist')" wire:navigate variant="subtle" class="text-sm">← Back to courses</flux:link>

    <flux:card class="mt-4">
        <flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">{{ $this->course?->course_code }}</flux:text>
        <flux:heading size="xl" level="2" class="mt-1">{{ $this->course?->course_name }}</flux:heading>
        <flux:text class="mt-2">
            Choose everyone who taught you this course this semester: lectures, tutorials and labs (up to {{ $max }}).
            Your feedback helps each lecturer improve their teaching.
        </flux:text>

        @unless ($canChange)
            <flux:callout class="mt-4" color="amber" icon="lock-closed" role="status">
                <flux:callout.text>Choosing lecturers is closed for this semester.</flux:callout.text>
            </flux:callout>
        @endunless

        {{-- ============ Your lecturers ============ --}}
        <section class="mt-6" aria-labelledby="chosen-heading">
            <div class="flex items-center justify-between gap-3">
                <flux:heading level="3" id="chosen-heading">Your lecturers</flux:heading>
                <flux:badge size="sm" color="zinc">{{ $this->chosen->count() }} of {{ $max }}</flux:badge>
            </div>

            @forelse ($this->chosen as $l)
                {{-- Phone: name on top, buttons on their own row, so they never cover the name. --}}
                <div wire:key="chosen-{{ $l->lecturer_id }}"
                     class="mt-2 flex flex-col gap-3 rounded-lg border border-zinc-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-white/10">
                    <div class="min-w-0">
                        <flux:heading class="break-words">{{ $l->name }}</flux:heading>
                        {{-- $l->source (pool/search) is admin metadata: never shown to the student. --}}
                        <flux:text size="sm" class="break-words">{{ $l->faculty_name ?: ($l->faculty_code ?? '') }}</flux:text>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($l->evaluated)
                            <flux:badge size="sm" color="green" icon="check">Evaluated</flux:badge>
                        @elseif ($canChange)
                            <flux:button variant="primary" size="sm" class="flex-1 sm:flex-none"
                                :href="route('student.addevaluation', ['course_id' => $courseId, 'academic_sessions_id' => $sessionId, 'lecturer_id' => $l->lecturer_id])"
                                wire:navigate>Evaluate</flux:button>
                            <flux:button size="sm" class="flex-1 sm:flex-none"
                                wire:click="remove({{ $l->lecturer_id }})"
                                aria-label="Remove {{ $l->name }}">Remove</flux:button>
                        @endif
                    </div>
                </div>
            @empty
                <flux:text class="mt-2 rounded-lg bg-zinc-50 px-4 py-3 dark:bg-white/5">You have not chosen anyone yet.</flux:text>
            @endforelse
        </section>

        @if ($canChange)
            @if ($full)
                <flux:callout class="mt-6" color="zinc" icon="information-circle" role="status">
                    <flux:callout.text>
                        You have chosen the maximum of {{ $max }} {{ Str::plural('lecturer', $max) }}. Remove one to choose someone else.
                    </flux:callout.text>
                </flux:callout>
            @endif

            {{--
                Tick = choose (add), untick = remove. A ticked box whose lecturer is
                already evaluated is locked; unticked boxes lock once the limit is
                reached. Which boxes are ticked is decided by the server: each
                group is bound to $poolTicked / $foundTicked, rewritten after every
                add/remove (UAT, 1 Dec 2026: with :checked + wire:change, the
                Remove button left the box ticked). Each card's key carries
                $version, so the cards' locked state is rebuilt too.

                .live on both groups: a tick IS the action (add/remove) and must
                be saved straight away, like a button click.
            --}}

            {{-- ============ Suggested lecturers (pool) ============ --}}
            <section class="mt-8" aria-labelledby="pool-heading">
                <flux:heading level="3" id="pool-heading">Lecturers teaching this course</flux:heading>

                @if ($this->pool->isNotEmpty())
                    <flux:text size="sm" class="mt-1">Tick everyone who taught you.</flux:text>

                    <flux:checkbox.group wire:model.live="poolTicked" variant="cards" class="mt-3 flex-col" aria-labelledby="pool-heading">
                        @foreach ($this->pool as $l)
                            @php
                                $id      = (int) $l->lecturer_id;
                                $isChose = isset($chosenIds[$id]);
                            @endphp
                            <flux:checkbox wire:key="pool-{{ $id }}-{{ $version }}" value="{{ $id }}"
                                :label="$l->name" :description="$l->faculty_name ?: ($l->faculty_code ?? '')"
                                :disabled="($isChose && isset($evaluatedIds[$id])) || (! $isChose && $full)"
                                wire:loading.attr="disabled" wire:target="poolTicked, foundTicked, remove" />
                        @endforeach
                    </flux:checkbox.group>

                    @if ($poolUsedUp)
                        <flux:text size="sm" class="mt-2" role="status">
                            You have chosen everyone listed for this course. If someone else taught you, search below.
                        </flux:text>
                    @endif
                @else
                    <flux:text class="mt-2">No suggestions for this course. Use the search below.</flux:text>
                @endif
            </section>

            {{-- ============ My lecturer isn't listed ============ --}}
            <section class="mt-8" aria-labelledby="search-heading">
                <flux:heading level="3" id="search-heading">My lecturer isn't listed</flux:heading>
                <flux:text size="sm" class="mt-1">
                    Search lecturers by name (at least 3 letters), or choose a faculty to see its lecturers.
                </flux:text>

                <div class="mt-3 grid gap-2 sm:grid-cols-[1fr_15rem]">
                    {{--
                        .live: results must follow the typing; debounced so it is one request per pause, not per key.
                        Shown in capitals (class:input="uppercase"), and phones open the capital-letter keyboard
                        (autocapitalize). Matching ignores case anyway, so "aminah" still finds "AMINAH".
                    --}}
                    <flux:input id="lecturer-search" type="search" icon="magnifying-glass"
                        wire:model.live.debounce.400ms="search"
                        maxlength="60" autocomplete="off" autocapitalize="characters" spellcheck="false"
                        class:input="uppercase" placeholder="e.g. AMINAH"
                        aria-label="Search lecturers by name" />

                    {{-- .live: picking a faculty should show its lecturers straight away. --}}
                    <flux:select wire:model.live="facultyId" aria-label="Filter by faculty">
                        <flux:select.option value="">All faculties</flux:select.option>
                        @foreach ($this->faculties as $f)
                            <flux:select.option value="{{ $f->faculty_id }}">{{ $f->faculty_name ?: $f->faculty_code }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                @if ($searching)
                    @if ($this->results->isNotEmpty())
                        <flux:checkbox.group wire:model.live="foundTicked" variant="cards" class="mt-3 flex-col" aria-labelledby="search-heading">
                            @foreach ($this->results as $l)
                                @php
                                    $id      = (int) $l->lecturer_id;
                                    $isChose = isset($chosenIds[$id]);
                                @endphp
                                <flux:checkbox wire:key="found-{{ $id }}-{{ $version }}" value="{{ $id }}"
                                    :label="$l->name" :description="$l->faculty_name ?: ($l->faculty_code ?? '')"
                                    :disabled="($isChose && isset($evaluatedIds[$id])) || (! $isChose && $full)"
                                    wire:loading.attr="disabled" wire:target="poolTicked, foundTicked, remove" />
                            @endforeach
                        </flux:checkbox.group>

                        @if ($this->results->count() >= $resultLimit)
                            <flux:text size="sm" class="mt-2" role="status">
                                Showing the first {{ $resultLimit }}. Type more of the name to narrow the list.
                            </flux:text>
                        @endif
                    @else
                        <flux:text class="mt-3" role="status">
                            No lecturer found. Check the spelling, or contact your faculty office.
                        </flux:text>
                    @endif
                @endif
            </section>
        @endif
    </flux:card>
</div>
</div>
