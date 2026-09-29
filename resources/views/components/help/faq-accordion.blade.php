{{--
    Single-column FAQ with topic chips (lecturer help desk).

    <x-help.faq-accordion
        :categories="$faqCategories"   // [['category' => .., 'chip' => (optional short label), 'items' => [['question' => .., 'answer' => ..]]]]
        :contact-url="route('lecturer.help.contact')"
        :manual-url="route('lecturer.help.manual')"
        :video-url="route('lecturer.help.video')" />

    Chips filter by topic, one answer open at a time. Alpine only (bundled with Livewire).
--}}
@props([
    'categories' => [],
    'contactUrl' => null,
    'manualUrl' => null,
    'videoUrl' => null,
])

@php
    // Flatten to one list so the card reads top-to-bottom like the design,
    // each row still tagged with its category.
    $rows = collect($categories)->flatMap(fn ($c) => collect($c['items'])->map(fn ($faq) => [
        'slug'     => Str::slug($c['category']),
        'category' => $c['category'],
        'question' => $faq['question'],
        'answer'   => $faq['answer'],
    ]))->values();
@endphp

<div class="mx-auto max-w-[50rem] px-4 py-10 sm:px-6 lg:py-14"
     x-data="{ topic: 'all', open: 0 }">

    {{-- ============ HEADER ============ --}}
    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-muted dark:text-zinc-400">Help Centre</p>
    <h1 class="mt-3 font-serif text-[32px] font-semibold leading-tight text-ink sm:text-[40px] dark:text-white">
        Frequently asked questions
    </h1>
    <p class="mt-4 max-w-[34rem] text-[15px] leading-7 text-text-2 dark:text-zinc-400">
        Answers about signing in, your evaluation results, reports and privacy.
        Can't find what you need? Contact the Help Desk below.
    </p>

    {{-- ============ TOPIC CHIPS ============ --}}
    <div class="mt-8 flex flex-wrap gap-2" role="tablist" aria-label="FAQ topics">
        @php
            $chips = collect([['slug' => 'all', 'label' => 'All', 'count' => $rows->count()]])
                ->concat(collect($categories)->map(fn ($c) => [
                    'slug'  => Str::slug($c['category']),
                    'label' => $c['chip'] ?? $c['category'],
                    'count' => count($c['items']),
                ]));
        @endphp

        @foreach ($chips as $chip)
            <button type="button" role="tab"
                    @click="topic = '{{ $chip['slug'] }}'; open = null"
                    :aria-selected="topic === '{{ $chip['slug'] }}'"
                    :class="topic === '{{ $chip['slug'] }}'
                        ? 'border-brand-900 bg-brand-900 text-white dark:border-brand-300 dark:bg-brand-300 dark:text-brand-900'
                        : 'border-line bg-white text-ink hover:border-brand-300 dark:border-white/10 dark:bg-slate-900 dark:text-zinc-200 dark:hover:border-white/30'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-4 py-2 text-[13.5px] font-semibold transition">
                {{ $chip['label'] }}
                <span :class="topic === '{{ $chip['slug'] }}' ? 'opacity-70' : 'text-muted dark:text-zinc-500'"
                      class="font-medium tabular-nums">{{ $chip['count'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- ============ QUESTIONS ============ --}}
    <div class="mt-6 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-white dark:divide-white/10 dark:border-white/10 dark:bg-slate-900">
        @foreach ($rows as $i => $row)
            <div wire:key="faq-{{ $i }}"
                 x-show="topic === 'all' || topic === '{{ $row['slug'] }}'">
                <button type="button"
                        id="faq-q-{{ $i }}"
                        aria-controls="faq-a-{{ $i }}"
                        :aria-expanded="open === {{ $i }}"
                        @click="open = open === {{ $i }} ? null : {{ $i }}"
                        class="flex w-full items-center gap-6 px-6 py-5 text-left transition hover:bg-canvas focus-visible:bg-canvas focus-visible:outline-none dark:hover:bg-white/5 dark:focus-visible:bg-white/5">
                    <span class="flex-1">
                        <span class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-muted dark:text-zinc-500">
                            {{ $row['category'] }}
                        </span>
                        <span class="mt-1 block text-[15.5px] font-semibold leading-6 text-ink dark:text-white">
                            {{ $row['question'] }}
                        </span>
                    </span>

                    <span :class="open === {{ $i }}
                              ? 'bg-brand-900 text-white dark:bg-brand-300 dark:text-brand-900'
                              : 'bg-brand-50 text-brand-900 dark:bg-white/10 dark:text-white'"
                          class="flex size-7 shrink-0 items-center justify-center rounded-full transition">
                        <svg class="size-3.5 transition-transform duration-200"
                             :class="open === {{ $i }} && 'rotate-45'"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                    </span>
                </button>

                <div id="faq-a-{{ $i }}" role="region" aria-labelledby="faq-q-{{ $i }}"
                     x-show="open === {{ $i }}" x-collapse
                     @if ($i !== 0) style="display: none" @endif>
                    <p class="max-w-[34rem] px-6 pb-6 text-[14.5px] leading-7 text-text-2 dark:text-zinc-400">
                        {{ $row['answer'] }}
                    </p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ============ CONTACT ============ --}}
    <div class="mt-10 rounded-2xl bg-brand-900 p-6 text-white sm:p-8 dark:bg-slate-800">
        <h2 class="font-serif text-xl font-semibold">Still need help?</h2>
        <p class="mt-1 text-[14px] text-brand-100">Watch a walkthrough, read the manual, or reach the Help Desk during office hours.</p>

        <div class="mt-5 grid gap-3 sm:grid-cols-3">
            @foreach (array_filter([
                ['url' => $videoUrl,   'icon' => 'play-circle',            'label' => 'Video guide', 'hint' => 'Step-by-step walkthrough', 'navigate' => true],
                ['url' => $manualUrl,  'icon' => 'book-open',              'label' => 'User manual', 'hint' => 'Open the PDF guide',       'navigate' => false],
                ['url' => $contactUrl, 'icon' => 'chat-bubble-left-right', 'label' => 'Contact us',  'hint' => 'Email, phone & office',    'navigate' => true],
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
