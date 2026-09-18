@php
    // Two-step for an account that already has a password, three when a code
    // is involved. Kept here so the markup below stays readable.
    $codePath    = in_array($step, ['verify', 'set-password'], true);
    $totalSteps  = $codePath ? 3 : 2;
    $currentStep = match ($step) {
        'identify'     => 1,
        'password'     => 2,
        'verify'       => 2,
        'set-password' => 3,
    };

    $heading = match ($step) {
        'set-password' => $intent === 'reset' ? __('Choose a new password') : __('Activate account'),
        'verify'       => __('Check your email'),
        default        => __('Sign in'),
    };

    $subheading = match ($step) {
        'identify'     => __('Identify yourself'),
        'password'     => __('Enter your password'),
        'verify'       => __('Enter the code we emailed you'),
        'set-password' => __('Choose a password'),
    };

    $field = 'w-full min-h-11 rounded-lg border-[1.5px] border-line bg-white px-3.5 py-3 text-[15px] text-ink outline-none transition focus:border-brand-500 focus:ring-[3px] focus:ring-brand-500/25 dark:border-neutral-700 dark:bg-neutral-800 dark:text-white';
    $label = 'text-[13px] font-semibold text-text-2 dark:text-neutral-300';
    $primary = 'min-h-12 w-full rounded-lg bg-brand-800 px-4 py-3.5 text-[15px] font-semibold text-white transition hover:bg-brand-900 disabled:opacity-60';
@endphp

<div>
    {{-- ============ CARD HEADER ============ --}}
    <div class="px-7 pt-6">
        <div class="flex items-center justify-between gap-4">
            <h1 class="font-serif text-[21px] font-semibold text-ink dark:text-white">
                {{ $heading }}
            </h1>

            <div class="flex items-center gap-1.5">
                @for ($i = 1; $i <= $totalSteps; $i++)
                    @if ($i > 1)
                        <span class="h-0.5 w-4 bg-line"></span>
                    @endif
                    <span class="flex size-[22px] items-center justify-center rounded-full text-[11px] font-semibold
                        @if ($i < $currentStep) bg-success text-white
                        @elseif ($i === $currentStep) bg-brand-800 text-white
                        @else border-[1.5px] border-line text-muted @endif">
                        {{ $i < $currentStep ? '✓' : $i }}
                    </span>
                @endfor
            </div>
        </div>

        <p class="mt-1 text-[13px] text-muted">
            {{ __('Step :current of :total', ['current' => $currentStep, 'total' => $totalSteps]) }} — {{ $subheading }}
        </p>
    </div>

    <div class="flex flex-col gap-[18px] px-7 pb-7 pt-[22px]">

        {{-- Non-error feedback, e.g. "we sent a code to ab•••@uis.edu.my". --}}
        @if ($notice)
            <p class="rounded-lg border border-brand-500/30 bg-brand-500/5 px-3.5 py-3 text-[13.5px] leading-[1.5] text-text-2 dark:border-brand-300/30 dark:text-neutral-300">
                {{ $notice }}
            </p>
        @endif

        {{-- ===== STEP 1: IDENTIFY ===== --}}
        @if ($step === 'identify')
            <form wire:submit="identify" class="flex flex-col gap-[18px]">
                <div class="flex flex-col gap-2">
                    <label for="identifier" class="{{ $label }}">
                        {{ __('Matric number, staff number, or university email') }}
                    </label>
                    <input id="identifier" wire:model="identifier" type="text" required autofocus autocomplete="username"
                           placeholder="{{ __('e.g. 23BE02223') }}" class="{{ $field }}" />
                    <p class="text-xs text-muted">{{ __('As printed on your student or staff card.') }}</p>
                    @error('identifier')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="identify" class="{{ $primary }}">
                    <span wire:loading.remove wire:target="identify">{{ __('Continue') }}</span>
                    <span wire:loading wire:target="identify">{{ __('Checking…') }}</span>
                </button>
            </form>
        @endif

        {{-- ===== IDENTITY CHIP (every step after the first) ===== --}}
        @if ($step !== 'identify' && $maskedEmail)
            <div class="flex items-center gap-2.5 rounded-lg border border-line bg-canvas px-3.5 py-2.5 dark:border-neutral-700 dark:bg-neutral-800">
                <span class="flex size-[30px] shrink-0 items-center justify-center rounded-full bg-brand-800 text-xs font-semibold text-white">
                    &#9993;
                </span>
                <div class="min-w-0">
                    <p class="truncate text-[13.5px] font-semibold text-ink dark:text-white">{{ $maskedEmail }}</p>
                    <p class="text-xs text-muted">{{ __('University email on file') }}</p>
                </div>
            </div>
        @endif

        {{-- ===== STEP 2a: PASSWORD ===== --}}
        @if ($step === 'password')
            <form wire:submit="login" class="flex flex-col gap-[18px]">
                <div class="flex flex-col gap-2">
                    <label for="password" class="{{ $label }}">{{ __('Password') }}</label>
                    <input id="password" wire:model="password" type="password" required autofocus autocomplete="current-password"
                           placeholder="{{ __('Your e-Soal Selidik password') }}" class="{{ $field }}" />
                    @error('password')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-text-2 dark:text-neutral-300">
                    <input wire:model="remember" type="checkbox" class="size-4 rounded accent-brand-800" />
                    {{ __('Remember me') }}
                </label>

                <button type="submit" wire:loading.attr="disabled" wire:target="login" class="{{ $primary }}">
                    <span wire:loading.remove wire:target="login">{{ __('Sign in') }}</span>
                    <span wire:loading wire:target="login">{{ __('Signing in…') }}</span>
                </button>

                <div class="flex items-center justify-between gap-3 text-[12.5px]">
                    <button type="button" wire:click="back" class="text-brand-800 hover:underline dark:text-brand-300">
                        &larr; {{ __('Not you?') }}
                    </button>
                    <button type="button" wire:click="forgotPassword" wire:loading.attr="disabled" wire:target="forgotPassword"
                            class="text-brand-800 hover:underline disabled:opacity-60 dark:text-brand-300">
                        <span wire:loading.remove wire:target="forgotPassword">{{ __('Forgot your password?') }}</span>
                        <span wire:loading wire:target="forgotPassword">{{ __('Sending…') }}</span>
                    </button>
                </div>
            </form>
        @endif

        {{-- ===== STEP 2b: VERIFY CODE ===== --}}
        @if ($step === 'verify')
            <form wire:submit="verifyCode" class="flex flex-col gap-[18px]">
                <p class="rounded-lg border border-line bg-canvas px-3.5 py-3 text-[13.5px] leading-[1.5] text-text-2 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                    @if ($intent === 'reset')
                        {{ __('To reset your password, enter the 6-digit code we just emailed you.') }}
                    @else
                        {{ __('This account has not been activated yet. Enter the 6-digit code we just emailed you to continue.') }}
                    @endif
                </p>

                <div class="flex flex-col gap-2">
                    <label for="code" class="{{ $label }}">{{ __('Verification code') }}</label>
                    <input id="code" wire:model="code" type="text" required autofocus
                           inputmode="numeric" autocomplete="one-time-code" maxlength="10"
                           placeholder="000000"
                           class="{{ $field }} text-center font-mono text-[22px] tracking-[0.5em]" />
                    @error('code')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="verifyCode" class="{{ $primary }}">
                    <span wire:loading.remove wire:target="verifyCode">{{ __('Verify') }}</span>
                    <span wire:loading wire:target="verifyCode">{{ __('Verifying…') }}</span>
                </button>

                <div class="flex items-center justify-between gap-3 text-[12.5px]"
                     x-data="{ left: @js($resendIn) }"
                     x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                    <button type="button" wire:click="back" class="text-brand-800 hover:underline dark:text-brand-300">
                        &larr; {{ __('Start over') }}
                    </button>
                    <button type="button" wire:click="resendCode" x-bind:disabled="left > 0"
                            wire:loading.attr="disabled" wire:target="resendCode"
                            class="text-brand-800 hover:underline disabled:cursor-not-allowed disabled:text-muted disabled:no-underline dark:text-brand-300">
                        <span x-show="left > 0" x-cloak>{{ __('Resend in') }} <span x-text="left"></span>s</span>
                        <span x-show="left === 0">{{ __('Resend code') }}</span>
                    </button>
                </div>

                <p class="text-xs text-muted">
                    {{ __('Not in your inbox? Check spam or junk. The code expires in 10 minutes.') }}
                </p>
            </form>
        @endif

        {{-- ===== STEP 3: SET PASSWORD ===== --}}
        @if ($step === 'set-password')
            <form wire:submit="setPassword" class="flex flex-col gap-[18px]">
                <p class="rounded-lg border border-success/30 bg-success/5 px-3.5 py-3 text-[13.5px] leading-[1.5] text-text-2 dark:text-neutral-300">
                    {{ __('Email verified. Choose a password to finish.') }}
                </p>

                <div class="flex flex-col gap-2">
                    <label for="new_password" class="{{ $label }}">{{ __('New password') }}</label>
                    <input id="new_password" wire:model="password" type="password" required autofocus autocomplete="new-password"
                           class="{{ $field }}" />
                    <p class="text-xs text-muted">
                        {{ __('At least 8 characters, including one uppercase letter and one number.') }}
                    </p>
                    @error('password')
                        <p class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2">
                    <label for="password_confirmation" class="{{ $label }}">{{ __('Confirm password') }}</label>
                    <input id="password_confirmation" wire:model="password_confirmation" type="password" required autocomplete="new-password"
                           placeholder="{{ __('Re-enter your password') }}" class="{{ $field }}" />
                </div>

                <label class="flex items-center gap-2 text-sm text-text-2 dark:text-neutral-300">
                    <input wire:model="remember" type="checkbox" class="size-4 rounded accent-brand-800" />
                    {{ __('Remember me') }}
                </label>

                <button type="submit" wire:loading.attr="disabled" wire:target="setPassword" class="{{ $primary }}">
                    <span wire:loading.remove wire:target="setPassword">{{ __('Save & sign in') }}</span>
                    <span wire:loading wire:target="setPassword">{{ __('Saving…') }}</span>
                </button>
            </form>
        @endif
    </div>
</div>
