<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Lecturer help desk → Contact. Flux free components only (no Flux Pro). --}}
    <div class="mb-8 max-w-2xl">
        <flux:text size="sm" class="font-semibold uppercase tracking-[0.12em] text-[var(--color-accent-content)]">Help Desk</flux:text>
        <flux:heading size="xl" level="1" class="mt-1 font-serif">Contact Us</flux:heading>
        <flux:text class="mt-1">For any inquiries or assistance, please contact us through the channels listed below.</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <flux:card>
            <div class="mb-3 flex size-10 items-center justify-center rounded-lg bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/5">
                <flux:icon.envelope class="size-5" />
            </div>
            <flux:heading>Email Support</flux:heading>
            <div class="mt-2 space-y-1 text-sm">
                <flux:link href="mailto:firdaus.hermansyah@uis.edu.my" class="block break-all">firdaus.hermansyah@uis.edu.my</flux:link>
            </div>
        </flux:card>

        <flux:card>
            <div class="mb-3 flex size-10 items-center justify-center rounded-lg bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/5">
                <flux:icon.phone class="size-5" />
            </div>
            <flux:heading>Phone</flux:heading>
            <div class="mt-2 space-y-1 text-sm">
                <flux:link href="tel:+601123697011" class="block">+6011-2369 7011 (Admin)</flux:link>
            </div>
        </flux:card>

        <flux:card>
            <div class="mb-3 flex size-10 items-center justify-center rounded-lg bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/5">
                <flux:icon.map-pin class="size-5" />
            </div>
            <flux:heading>Office</flux:heading>
            <flux:text class="mt-2">Pusat Akademik, Blok Teknologi Maklumat, <br> Aras 2, Universiti Islam Selangor (UIS)</flux:text>
        </flux:card>

        <flux:card>
            <div class="mb-3 flex size-10 items-center justify-center rounded-lg bg-brand-50 text-[var(--color-accent-content)] dark:bg-white/5">
                <flux:icon.clock class="size-5" />
            </div>
            <flux:heading>Operating Hours</flux:heading>

            <dl class="mt-2 space-y-3 text-sm">
                <div>
                    <dt class="font-medium text-zinc-800 dark:text-zinc-200">Monday - Friday</dt>
                    <dd class="text-zinc-500 dark:text-zinc-400">8:30 AM - 5:30 PM</dd>
                </div>
                <div>
                    <dt class="font-medium text-zinc-800 dark:text-zinc-200">Break Hours</dt>
                    <dd class="mt-1 space-y-1 text-zinc-500 dark:text-zinc-400">
                        <p><span class="font-medium text-zinc-700 dark:text-zinc-300">Monday - Thursday:</span> 1:00 PM - 2:00 PM</p>
                        <p><span class="font-medium text-zinc-700 dark:text-zinc-300">Friday:</span> 12:30 PM - 2:00 PM</p>
                    </dd>
                </div>
            </dl>
        </flux:card>
    </div>

    <flux:callout class="mt-6" icon="question-mark-circle" color="zinc">
        <flux:callout.text>
            Quick answers to common questions are in the
            <flux:callout.link :href="route('lecturer.help.faqs')" wire:navigate>FAQ</flux:callout.link>.
        </flux:callout.text>
    </flux:callout>
</div>
