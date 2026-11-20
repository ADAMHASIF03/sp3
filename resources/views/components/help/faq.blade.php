{{--
    FAQ page for the student AND lecturer help desks.
    Flux free components only (no Flux Pro: the accordion stays native <details>).

    <x-help.faq
        :categories="$faqCategories"      // [['category' => .., 'chip' => (optional short label), 'icon' => .., 'items' => [['question' => .., 'answer' => ..]]]]
        audience="students"
        :contact-url="route('student.help.contact')"
        :manual-url="route('student.help.manual')"
        :video-url="route('student.help.video')" />

    Search is client-side (Alpine, bundled with Livewire) — no server round-trips.
--}}
@props([
    'categories' => [],
    'audience' => 'users',
    'contactUrl' => null,
    'manualUrl' => null,
    'videoUrl' => null,
])

@php
    $totalQuestions = collect($categories)->sum(fn ($c) => count($c['items']));
@endphp

<div
    class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14"
    x-data="{
        q: '',
        term() { return this.q.trim().toLowerCase() },
        matches(text) { return this.term() === '' || text.includes(this.term()) },
        resultCount() {
            if (this.term() === '') return {{ $totalQuestions }};
            return [...this.$root.querySelectorAll('[data-search]')]
                .filter(el => el.dataset.search.includes(this.term())).length;
        },
    }"
    x-on:keydown.window.slash="if (! ['INPUT','TEXTAREA'].includes($event.target.tagName)) { $event.preventDefault(); $refs.search.focus() }"
>

    {{-- ============ HEADER ============ --}}
    <div class="mb-8 max-w-2xl">
        <flux:text size="sm" class="font-semibold uppercase tracking-[0.12em] text-[var(--color-accent-content)]">Help Desk</flux:text>
        <flux:heading size="xl" level="1" class="mt-1 font-serif">Frequently asked questions</flux:heading>
        <flux:text class="mt-1">
            {{ $totalQuestions }} answers for {{ $audience }} about evaluations, your account and getting support.
        </flux:text>

        {{-- Search --}}
        <flux:input class="mt-5" icon="magnifying-glass" kbd="/" clearable
            x-ref="search" x-model="q" x-on:keydown.escape="q = ''"
            type="text" autocomplete="off"
            placeholder="Search questions, e.g. password, verification code…"
            aria-label="Search FAQs" />

        <flux:text size="sm" class="mt-2" x-show="q !== ''" style="display: none" aria-live="polite">
            <span x-text="resultCount()"></span> result(s) for “<span x-text="q.trim()"></span>”
        </flux:text>
    </div>

    {{-- ============ MOBILE TOPIC CHIPS ============ --}}
    <nav x-show="q === ''" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 lg:hidden" aria-label="FAQ topics">
        @foreach ($categories as $category)
            <flux:button size="sm" class="shrink-0 rounded-full!" href="#faq-{{ Str::slug($category['category']) }}">
                {{ $category['chip'] ?? $category['category'] }}
                <span class="text-zinc-400 dark:text-zinc-500">{{ count($category['items']) }}</span>
            </flux:button>
        @endforeach
    </nav>

    <div class="grid gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">

        {{-- ============ DESKTOP TOPIC NAV ============ --}}
        <aside class="hidden lg:block">
            <div class="sticky top-6">
                <flux:text size="sm" class="mb-2 px-3 font-semibold uppercase tracking-[0.12em]">Topics</flux:text>

                <flux:navlist aria-label="FAQ topics">
                    @foreach ($categories as $category)
                        <flux:navlist.item :current="false"
                            href="#faq-{{ Str::slug($category['category']) }}"
                            :icon="$category['icon'] ?? 'question-mark-circle'"
                            :badge="count($category['items'])">
                            {{ $category['category'] }}
                        </flux:navlist.item>
                    @endforeach
                </flux:navlist>

                @if ($contactUrl)
                    <a href="{{ $contactUrl }}" wire:navigate class="group mt-6 block">
                        <flux:card size="sm" class="bg-brand-50 transition group-hover:border-brand-300 dark:bg-white/5">
                            <flux:heading>Can't find an answer?</flux:heading>
                            <flux:text size="sm" class="mt-0.5">Contact the Help Desk &rarr;</flux:text>
                        </flux:card>
                    </a>
                @endif
            </div>
        </aside>

        {{-- ============ QUESTIONS ============ --}}
        <div class="min-w-0 space-y-10">
            @foreach ($categories as $category)
                @php $slug = Str::slug($category['category']); @endphp

                <section id="faq-{{ $slug }}" class="scroll-mt-6"
                         x-show="[...$el.querySelectorAll('[data-search]')].some(el => matches(el.dataset.search))">
                    <div class="mb-3 flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/5">
                            <flux:icon :name="$category['icon'] ?? 'question-mark-circle'" variant="outline" class="size-5" />
                        </span>
                        <flux:heading size="lg" level="2">{{ $category['category'] }}</flux:heading>
                    </div>

                    {{-- Native <details> accordion: Flux's accordion is a Pro component. --}}
                    <flux:card class="divide-y divide-zinc-200 overflow-hidden p-0 dark:divide-white/10">
                        @foreach ($category['items'] as $faq)
                            @php $search = Str::lower($faq['question'] . ' ' . $faq['answer']); @endphp

                            <details class="group"
                                     data-search="{{ $search }}"
                                     x-show="matches($el.dataset.search)"
                                     :open="term() !== '' && matches($el.dataset.search)">
                                <summary class="flex cursor-pointer list-none items-start gap-4 px-5 py-4 transition hover:bg-zinc-50 focus-visible:bg-zinc-50 focus-visible:outline-none dark:hover:bg-white/5 dark:focus-visible:bg-white/5 [&::-webkit-details-marker]:hidden">
                                    <span class="flex-1 text-[14.5px] font-medium leading-6 text-zinc-800 group-open:text-[var(--color-accent-content)] dark:text-zinc-100">
                                        {{ $faq['question'] }}
                                    </span>
                                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full border border-zinc-200 text-zinc-400 transition group-open:rotate-45 group-open:border-[var(--color-accent-content)] group-open:text-[var(--color-accent-content)] dark:border-white/10">
                                        <flux:icon.plus variant="micro" class="size-3.5" />
                                    </span>
                                </summary>
                                <div class="px-5 pb-5 pr-14">
                                    <flux:text class="leading-6">{{ $faq['answer'] }}</flux:text>
                                </div>
                            </details>
                        @endforeach
                    </flux:card>
                </section>
            @endforeach

            {{-- Empty state --}}
            <div x-show="term() !== '' && resultCount() === 0" style="display: none"
                 class="rounded-2xl border border-dashed border-zinc-300 px-6 py-12 text-center dark:border-white/10">
                <flux:icon.magnifying-glass class="mx-auto mb-3 size-8 text-zinc-300 dark:text-zinc-600" />
                <flux:heading>No matching questions</flux:heading>
                <flux:text class="mt-1">Try a different word, or contact the Help Desk.</flux:text>
                <flux:button variant="ghost" size="sm" class="mt-4" x-on:click="q = ''; $refs.search.focus()">Clear search</flux:button>
            </div>

            {{-- ============ STILL NEED HELP ============ --}}
            <div class="rounded-2xl bg-brand-800 p-6 text-white sm:p-8 dark:bg-brand-900">
                <h2 class="font-serif text-xl font-semibold">Still need help?</h2>
                <p class="mt-1 text-sm text-brand-100">Watch a walkthrough, read the manual, or reach the Help Desk during office hours.</p>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    @foreach (array_filter([
                        ['url' => $videoUrl,   'icon' => 'play-circle',  'label' => 'Video guide',  'hint' => 'Step-by-step walkthrough', 'navigate' => true],
                        ['url' => $manualUrl,  'icon' => 'book-open',    'label' => 'User manual',  'hint' => 'Open the PDF guide',       'navigate' => false],
                        ['url' => $contactUrl, 'icon' => 'chat-bubble-left-right', 'label' => 'Contact us', 'hint' => 'Email, phone & office', 'navigate' => true],
                    ], fn ($l) => $l['url']) as $link)
                        <a href="{{ $link['url'] }}"
                           @if ($link['navigate']) wire:navigate @else target="_blank" rel="noopener" @endif
                           class="flex items-center gap-3 rounded-xl bg-white/10 px-4 py-3 transition hover:bg-white/15">
                            <flux:icon :name="$link['icon']" variant="outline" class="size-5 shrink-0" />
                            <span>
                                <span class="block text-sm font-semibold">{{ $link['label'] }}</span>
                                <span class="block text-xs text-brand-100">{{ $link['hint'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
