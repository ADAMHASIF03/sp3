<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Lecturer help desk → Video guide. Flux free components only (no Flux Pro). --}}
    <div class="mb-6 max-w-2xl">
        <flux:text size="sm" class="font-semibold uppercase tracking-[0.12em] text-[var(--color-accent-content)]">Help Desk</flux:text>
        <flux:heading size="xl" level="1" class="mt-1 font-serif">Manual Video</flux:heading>
        <flux:text class="mt-1">Video panduan penggunaan sistem untuk pensyarah.</flux:text>
    </div>

    <flux:card class="overflow-hidden p-0">
        <video controls class="aspect-video w-full bg-black" preload="metadata">
            <source src="{{ route('lecturer.help.video.stream') }}" type="video/mp4">
            Browser anda tidak menyokong paparan video.
        </video>
    </flux:card>

    <div class="mt-6 flex flex-wrap gap-2">
        <flux:button icon="book-open" :href="route('lecturer.help.manual')" target="_blank" rel="noopener">User manual (PDF)</flux:button>
        <flux:button icon="question-mark-circle" :href="route('lecturer.help.faqs')" wire:navigate>FAQ</flux:button>
        <flux:button icon="chat-bubble-left-right" :href="route('lecturer.help.contact')" wire:navigate>Contact us</flux:button>
    </div>
</div>
