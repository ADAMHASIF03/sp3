<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Profile')" :subheading="__('Your account details')">

        @if ($this->canEdit())
            <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
                <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />
                <flux:input wire:model="email" :label="__('Email')" type="email" autocomplete="email" />

                <div class="flex items-center gap-4">
                    <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>

                    <x-action-message class="me-3" on="profile-updated">
                        {{ __('Saved.') }}
                    </x-action-message>
                </div>
            </form>
        @else
            <div class="my-6 w-full space-y-6">
                <div>
                    <flux:label>{{ __('Name') }}</flux:label>
                    <p class="mt-1 text-sm text-gray-800 dark:text-neutral-200">
                        {{ Auth::user()->name ?? '—' }}
                    </p>
                </div>

                @php $identifier = Auth::user()->lecturer?->staff_number ?? Auth::user()->student?->matric_number; @endphp

                @if ($identifier)
                    <div>
                        <flux:label>
                            {{ Auth::user()->role === 'Lecturer' ? __('Staff Number') : __('Matric Number') }}
                        </flux:label>
                        <p class="mt-1 text-sm text-gray-800 dark:text-neutral-200">{{ $identifier }}</p>
                    </div>
                @endif

                <div class="rounded-lg border border-line bg-canvas p-4 text-sm text-muted dark:border-neutral-800 dark:bg-neutral-800/40">
                    Maklumat ini diselaraskan daripada sistem pusat universiti dan tidak boleh diubah di sini.
                    <br><br>
                    Anda masih boleh menukar kata laluan melalui menu <strong>Password</strong>.
                </div>
            </div>
        @endif

    </x-settings.layout>
</section>
