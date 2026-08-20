<div class="p-6">
    <flux:heading size="xl">FAQs</flux:heading>
    <flux:subheading class="mb-6">
        Frequently Asked Questions
    </flux:subheading>

    <div class="space-y-8">

        @foreach ($faqCategories as $category)

            <div>
                <flux:heading
                    size="lg"
                    class="mb-3 text-[#4b49ac] dark:text-[#9b98ff]"
                >
                    {{ $category['category'] }}
                </flux:heading>

                <div class="space-y-3">

                    @foreach ($category['items'] as $faq)

                        <details class="group rounded-xl border p-4 dark:border-zinc-700">

                            <summary class="flex cursor-pointer list-none items-center justify-between font-medium">
                                <span>
                                    {{ $faq['question'] }}
                                </span>

                                <flux:icon.chevron-down
                                    class="size-4 shrink-0 transition-transform group-open:rotate-180"
                                />
                            </summary>

                            <p class="mt-3 text-sm text-zinc-500">
                                {{ $faq['answer'] }}
                            </p>

                        </details>

                    @endforeach

                </div>
            </div>

        @endforeach

    </div>
</div>