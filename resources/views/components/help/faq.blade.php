{{--
    Shared FAQ page for lecturer & student help desks.

    <x-help.faq
        :categories="$faqCategories"      // [['category' => .., 'icon' => .., 'items' => [['question' => .., 'answer' => ..]]]]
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
    @keydown.window.slash="if (! ['INPUT','TEXTAREA'].includes($event.target.tagName)) { $event.preventDefault(); $refs.search.focus() }"
>

    {{-- ============ HEADER ============ --}}
    <div class="mb-8 max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-brand-700 dark:text-brand-300">Help Desk</p>
        <h1 class="mt-1 font-serif text-[26px] font-semibold leading-[34px] text-ink dark:text-white">
            Frequently asked questions
        </h1>
        <p class="mt-1 text-[13.5px] leading-5 text-muted dark:text-zinc-400">
            {{ $totalQuestions }} answers for {{ $audience }} about evaluations, your account and getting support.
        </p>

        {{-- Search --}}
        <div class="relative mt-5">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 size-[18px] -translate-y-1/2 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
            <input
                x-ref="search"
                x-model="q"
                @keydown.escape="q = ''"
                type="text"
                placeholder="Search questions, e.g. password, verification code…"
                aria-label="Search FAQs"
                class="w-full rounded-xl border border-line bg-white py-3 pl-11 pr-20 text-sm text-ink shadow-sm outline-none transition placeholder:text-muted focus:border-brand-500 focus:ring-4 focus:ring-brand-100 dark:border-white/10 dark:bg-slate-900 dark:text-white dark:focus:ring-brand-800/40"
            >
            <kbd x-show="q === ''"
                 class="absolute right-3 top-1/2 hidden -translate-y-1/2 rounded-md border border-line px-1.5 py-0.5 text-[11px] font-medium text-muted sm:block dark:border-white/10">/</kbd>
            <button x-show="q !== ''" style="display: none" type="button" @click="q = ''; $refs.search.focus()"
                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-medium text-muted hover:bg-canvas hover:text-ink dark:hover:bg-white/5 dark:hover:text-white">
                Clear
            </button>
        </div>
        <p x-show="q !== ''" style="display: none" class="mt-2 text-xs text-muted" aria-live="polite">
            <span x-text="resultCount()"></span> result(s) for “<span x-text="q.trim()"></span>”
        </p>
    </div>

    {{-- ============ MOBILE TOPIC CHIPS ============ --}}
    <nav x-show="q === ''" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 lg:hidden" aria-label="FAQ topics">
        @foreach ($categories as $category)
            <a href="#faq-{{ Str::slug($category['category']) }}"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1.5 text-[13px] font-medium text-text-2 hover:border-brand-300 hover:text-brand-800 dark:border-white/10 dark:bg-slate-900 dark:text-zinc-300">
                {{ $category['category'] }}
                <span class="text-muted">{{ count($category['items']) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="grid gap-8 lg:grid-cols-[240px_minmax(0,1fr)]">

        {{-- ============ DESKTOP TOPIC NAV ============ --}}
        <aside class="hidden lg:block">
            <nav class="sticky top-6" aria-label="FAQ topics">
                <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-[0.12em] text-muted">Topics</p>
                <ul class="space-y-0.5">
                    @foreach ($categories as $category)
                        <li>
                            <a href="#faq-{{ Str::slug($category['category']) }}"
                               class="group flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13.5px] text-text-2 transition hover:bg-brand-50 hover:text-brand-800 dark:text-zinc-300 dark:hover:bg-white/5 dark:hover:text-white">
                                <flux:icon :name="$category['icon'] ?? 'question-mark-circle'" variant="outline"
                                           class="size-[18px] shrink-0 text-muted group-hover:text-brand-700 dark:group-hover:text-brand-300" />
                                <span class="flex-1 truncate">{{ $category['category'] }}</span>
                                <span class="text-xs tabular-nums text-muted">{{ count($category['items']) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($contactUrl)
                    <a href="{{ $contactUrl }}" wire:navigate
                       class="mt-6 block rounded-xl border border-line bg-brand-50 p-4 transition hover:border-brand-300 dark:border-white/10 dark:bg-white/5">
                        <p class="text-[13.5px] font-semibold text-ink dark:text-white">Can't find an answer?</p>
                        <p class="mt-0.5 text-xs text-muted">Contact the Help Desk &rarr;</p>
                    </a>
                @endif
            </nav>
        </aside>

        {{-- ============ QUESTIONS ============ --}}
        <div class="min-w-0 space-y-10">
            @foreach ($categories as $category)
                @php $slug = Str::slug($category['category']); @endphp

                <section id="faq-{{ $slug }}" class="scroll-mt-6"
                         x-show="[...$el.querySelectorAll('[data-search]')].some(el => matches(el.dataset.search))">
                    <div class="mb-3 flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-800 dark:bg-white/5 dark:text-brand-300">
                            <flux:icon :name="$category['icon'] ?? 'question-mark-circle'" variant="outline" class="size-5" />
                        </span>
                        <h2 class="text-[17px] font-semibold text-ink dark:text-white">{{ $category['category'] }}</h2>
                    </div>

                    <div class="divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white shadow-[0_8px_28px_oklch(0.30_0.07_250/0.06)] dark:divide-white/10 dark:border-white/10 dark:bg-slate-900">
                        @foreach ($category['items'] as $faq)
                            @php $search = Str::lower($faq['question'] . ' ' . $faq['answer']); @endphp

                            <details class="group"
                                     data-search="{{ $search }}"
                                     x-show="matches($el.dataset.search)"
                                     :open="term() !== '' && matches($el.dataset.search)">
                                <summary class="flex cursor-pointer list-none items-start gap-4 px-5 py-4 transition hover:bg-canvas focus-visible:bg-canvas focus-visible:outline-none dark:hover:bg-white/5 dark:focus-visible:bg-white/5 [&::-webkit-details-marker]:hidden">
                                    <span class="flex-1 text-[14.5px] font-medium leading-6 text-ink group-open:text-brand-800 dark:text-zinc-100 dark:group-open:text-brand-300">
                                        {{ $faq['question'] }}
                                    </span>
                                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full border border-line text-muted transition group-open:rotate-45 group-open:border-brand-300 group-open:text-brand-800 dark:border-white/10 dark:group-open:text-brand-300">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                                    </span>
                                </summary>
                                <div class="px-5 pb-5 pr-14">
                                    <p class="text-[13.5px] leading-6 text-text-2 dark:text-zinc-400">{{ $faq['answer'] }}</p>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Empty state --}}
            <div x-show="term() !== '' && resultCount() === 0" style="display: none"
                 class="rounded-2xl border border-dashed border-line px-6 py-12 text-center dark:border-white/10">
                <p class="text-[15px] font-semibold text-ink dark:text-white">No matching questions</p>
                <p class="mt-1 text-[13.5px] text-muted">Try a different word, or contact the Help Desk.</p>
                <button type="button" @click="q = ''; $refs.search.focus()"
                        class="mt-4 text-[13.5px] font-semibold text-brand-800 hover:underline dark:text-brand-300">Clear search</button>
            </div>

            {{-- ============ STILL NEED HELP ============ --}}
            <div class="rounded-2xl bg-brand-800 p-6 text-white sm:p-8 dark:bg-slate-800">
                <h2 class="font-serif text-xl font-semibold">Still need help?</h2>
                <p class="mt-1 text-[13.5px] text-brand-100">Watch a walkthrough, read the manual, or reach the Help Desk during office hours.</p>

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
                                <span class="block text-[13.5px] font-semibold">{{ $link['label'] }}</span>
                                <span class="block text-xs text-brand-100">{{ $link['hint'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
