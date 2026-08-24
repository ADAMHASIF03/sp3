<div>
    {{-- ============ CARD HEADER ============ --}}
    <div class="px-7 pt-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="font-serif text-[21px] font-semibold text-ink dark:text-white">
                @if ($step === 'activate')
                    {{ __('Activate account') }}
                @else
                    {{ __('Sign in') }}
                @endif
            </h1>

            @php $onStepTwo = $step !== 'identify'; @endphp
            <div class="flex items-center gap-1.5">
                <span class="flex size-[22px] items-center justify-center rounded-full text-[11px] font-semibold
                    {{ $onStepTwo ? 'bg-success text-white' : 'bg-brand-800 text-white' }}">
                    {{ $onStepTwo ? '✓' : '1' }}
                </span>
                <span class="h-0.5 w-4 bg-line"></span>
                <span class="flex size-[22px] items-center justify-center rounded-full text-[11px] font-semibold
                    {{ $onStepTwo ? 'bg-brand-800 text-white' : 'border-[1.5px] border-line text-muted' }}">
                    2
                </span>
            </div>
        </div>

        <p class="mt-1 text-[13px] text-muted">
            @if ($step === 'identify')
                {{ __('Step 1 of 2 — Identify yourself') }}
            @elseif ($step === 'activate')
                {{ __('Step 2 of 2 — Choose a password') }}
            @else
                {{ __('Step 2 of 2 — Enter your password') }}
            @endif
        </p>
    </div>

    <div class="flex flex-col gap-[18px] px-7 pb-7 pt-[22px]">

        <x-auth-session-status :status="session('status')" />

        {{-- ===== STEP 1: IDENTIFY ===== --}}
        @if ($step === 'identify')
            <form wire:submit="identify" class="flex flex-col gap-[18px]">
                <div class="flex flex-col gap-2">
                    <label for="identifier" class="text-[13px] font-semibold text-text-2 dark:text-neutral-300">
                        {{ __('Matric number, staff number, or email') }}
                    </label>
                    <input id="identifier" wire:model="identifier" type="text" required autofocus autocomplete="username"
                           placeholder="{{ __('e.g. 23BE02223') }}"
                           class="w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white" />
                    <p class="text-xs text-muted">{{ __('As printed on your student or staff card.') }}</p>
                    @error('identifier')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="identify"
                        class="min-h-12 w-full rounded-lg bg-brand-800 px-4 py-3.5 text-[15px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60">
                    <span wire:loading.remove wire:target="identify">{{ __('Continue') }}</span>
                    <span wire:loading wire:target="identify">{{ __('Checking…') }}</span>
                </button>
            </form>
        @endif

        {{-- ===== IDENTITY CHIP (steps 2a / 2b) ===== --}}
        @if ($step !== 'identify')
            <div class="flex items-center gap-2.5 rounded-lg border border-line bg-canvas px-3.5 py-2.5 dark:border-neutral-700 dark:bg-neutral-800">
                <span class="flex size-[30px] shrink-0 items-center justify-center rounded-full bg-brand-800 text-xs font-semibold text-white">
                    {{ Str::of($resolvedName)->substr(0, 1)->upper() }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-[13.5px] font-semibold text-ink dark:text-white">{{ $resolvedName }}</p>
                </div>
            </div>
        @endif

        {{-- ===== STEP 2a: PASSWORD ===== --}}
        @if ($step === 'password')
            <form wire:submit="login" class="flex flex-col gap-[18px]">
                <div class="flex flex-col gap-2">
                    <label for="password" class="text-[13px] font-semibold text-text-2 dark:text-neutral-300">
                        {{ __('Password') }}
                    </label>
                    <input id="password" wire:model="password" type="password" required autofocus autocomplete="current-password"
                           placeholder="{{ __('University account password') }}"
                           class="w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white" />
                    @error('password')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-text-2 dark:text-neutral-300">
                    <input wire:model="remember" type="checkbox" class="size-4 rounded accent-brand-800" />
                    {{ __('Remember me') }}
                </label>

                <button type="button" wire:click="back"
                        class="text-[12.5px] text-brand-800 hover:underline dark:text-brand-300">
                    &larr; {{ __('Not You ?') }}
                </button>

                <button type="submit" wire:loading.attr="disabled" wire:target="login"
                        class="min-h-12 w-full rounded-lg bg-brand-800 px-4 py-3.5 text-[15px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60">
                    <span wire:loading.remove wire:target="login">{{ __('Sign in') }}</span>
                    <span wire:loading wire:target="login">{{ __('Signing in…') }}</span>
                </button>
            </form>
        @endif

        {{-- ===== STEP 2b: ACTIVATE ===== --}}
        @if ($step === 'activate')
            <form wire:submit="activate" class="flex flex-col gap-[18px]">
                <p class="rounded-lg border border-line bg-canvas px-3.5 py-3 text-[13.5px] leading-[1.5] text-text-2 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                    {{ __('This account has not been activated yet. Confirm your date of birth and choose a password to finish setting it up.') }}
                </p>

                <div class="flex flex-col gap-2">
                    <label for="date_of_birth" class="text-[13px] font-semibold text-text-2 dark:text-neutral-300">
                        {{ __('Date of birth') }}
                    </label>
                    <input id="date_of_birth" wire:model="date_of_birth" type="date" required autofocus
                           class="w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white" />
                    <p class="text-xs text-muted">{{ __('As recorded with the university.') }}</p>
                    @error('date_of_birth')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2">
                    <label for="new_password" class="text-[13px] font-semibold text-text-2 dark:text-neutral-300">
                        {{ __('New password') }}
                    </label>
                    <input id="new_password" wire:model="password" type="password" required autocomplete="new-password"
                           placeholder="{{ __('At least 8 characters') }}"
                           class="w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white" />
                    @error('password')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2">
                    <label for="password_confirmation" class="text-[13px] font-semibold text-text-2 dark:text-neutral-300">
                        {{ __('Confirm password') }}
                    </label>
                    <input id="password_confirmation" wire:model="password_confirmation" type="password" required autocomplete="new-password"
                           placeholder="{{ __('Re-enter your password') }}"
                           class="w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white" />
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="activate"
                        class="min-h-12 w-full rounded-lg bg-brand-800 px-4 py-3.5 text-[15px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60">
                    <span wire:loading.remove wire:target="activate">{{ __('Activate & sign in') }}</span>
                    <span wire:loading wire:target="activate">{{ __('Activating…') }}</span>
                </button>
            </form>
        @endif
    </div>
</div>
