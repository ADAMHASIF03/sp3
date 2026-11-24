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
@endphp

{{-- Sign-in card. Flux free components; every wire:model / wire:submit /
     wire:click target is the same as before the redesign. Flux buttons show
     their own spinner while their action runs. --}}
<div>
    {{-- ============ CARD HEADER ============ --}}
    <div class="px-7 pt-6">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl" level="1" class="font-serif">{{ $heading }}</flux:heading>

            {{-- Step dots (no Flux equivalent). --}}
            <div class="flex items-center gap-1.5" aria-hidden="true">
                @for ($i = 1; $i <= $totalSteps; $i++)
                    @if ($i > 1)
                        <span class="h-0.5 w-4 bg-line"></span>
                    @endif
                    <span @class([
                        'flex size-[22px] items-center justify-center rounded-full text-[11px] font-semibold',
                        'bg-success text-white' => $i < $currentStep,
                        'bg-brand-800 text-white' => $i === $currentStep,
                        'border-[1.5px] border-line text-muted' => $i > $currentStep,
                    ])>
                        @if ($i < $currentStep)
                            <flux:icon.check variant="micro" class="size-3" />
                        @else
                            {{ $i }}
                        @endif
                    </span>
                @endfor
            </div>
        </div>

        <flux:text class="mt-1">
            {{ __('Step :current of :total', ['current' => $currentStep, 'total' => $totalSteps]) }} — {{ $subheading }}
        </flux:text>
    </div>

    <div class="flex flex-col gap-5 px-7 pb-7 pt-5">

        {{-- Non-error feedback, e.g. "we sent a code to ab•••@uis.edu.my". --}}
        @if ($notice)
            <flux:callout icon="information-circle" color="blue">
                <flux:callout.text>{{ $notice }}</flux:callout.text>
            </flux:callout>
        @endif

        {{-- ===== STEP 1: IDENTIFY ===== --}}
        @if ($step === 'identify')
            <form wire:submit="identify" class="flex flex-col gap-5">
                <flux:input wire:model="identifier" type="text" required autofocus autocomplete="username"
                    :label="__('Matric number, staff number, or university email')"
                    :placeholder="__('e.g. 23BE02223')"
                    :description:trailing="__('As printed on your student or staff card.')" />

                <flux:button type="submit" variant="primary" class="w-full">{{ __('Continue') }}</flux:button>
            </form>
        @endif

        {{-- ===== IDENTITY CHIP (every step after the first) ===== --}}
        @if ($step !== 'identify' && $maskedEmail)
            <div class="flex items-center gap-3 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-800 text-white">
                    <flux:icon.envelope variant="micro" class="size-4" />
                </span>
                <div class="min-w-0">
                    <flux:heading class="truncate">{{ $maskedEmail }}</flux:heading>
                    <flux:text class="text-xs">{{ __('University email on file') }}</flux:text>
                </div>
            </div>
        @endif

        {{-- ===== STEP 2a: PASSWORD ===== --}}
        @if ($step === 'password')
            <form wire:submit="login" class="flex flex-col gap-5">
                <flux:input wire:model="password" type="password" viewable required autofocus autocomplete="current-password"
                    :label="__('Password')"
                    :placeholder="__('Your e-Soal Selidik password')" />

                <flux:checkbox wire:model="remember" :label="__('Remember me')" />

                <flux:button type="submit" variant="primary" class="w-full">{{ __('Sign in') }}</flux:button>

                <div class="flex items-center justify-between gap-3">
                    <flux:button size="sm" variant="ghost" icon="arrow-left" wire:click="back">{{ __('Not you?') }}</flux:button>
                    <flux:button size="sm" variant="ghost" wire:click="forgotPassword">{{ __('Forgot your password?') }}</flux:button>
                </div>
            </form>
        @endif

        {{-- ===== STEP 2b: VERIFY CODE ===== --}}
        @if ($step === 'verify')
            <form wire:submit="verifyCode" class="flex flex-col gap-5">
                <flux:callout icon="envelope">
                    <flux:callout.text>
                        @if ($intent === 'reset')
                            {{ __('To reset your password, enter the 6-digit code we just emailed you.') }}
                        @else
                            {{ __('This account has not been activated yet. Enter the 6-digit code we just emailed you to continue.') }}
                        @endif
                    </flux:callout.text>
                </flux:callout>

                <flux:input wire:model="code" type="text" required autofocus
                    inputmode="numeric" autocomplete="one-time-code" maxlength="10"
                    placeholder="000000"
                    :label="__('Verification code')"
                    class:input="text-center font-mono text-xl tracking-[0.5em]" />

                <flux:button type="submit" variant="primary" class="w-full">{{ __('Verify') }}</flux:button>

                {{-- Resend countdown: $resendIn comes from the server (locked),
                     Alpine only counts it down for display. --}}
                <div class="flex items-center justify-between gap-3"
                     x-data="{ left: @js($resendIn) }"
                     x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                    <flux:button size="sm" variant="ghost" icon="arrow-left" wire:click="back">{{ __('Start over') }}</flux:button>
                    <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="resendCode" x-bind:disabled="left > 0">
                        <span x-show="left > 0" x-cloak>{{ __('Resend in') }} <span x-text="left"></span>s</span>
                        <span x-show="left === 0">{{ __('Resend code') }}</span>
                    </flux:button>
                </div>

                <flux:text class="text-xs">
                    {{ __('Not in your inbox? Check spam or junk. The code expires in 10 minutes.') }}
                </flux:text>
            </form>
        @endif

        {{-- ===== STEP 3: SET PASSWORD ===== --}}
        @if ($step === 'set-password')
            <form wire:submit="setPassword" class="flex flex-col gap-5">
                <flux:callout variant="success" icon="check-circle">
                    <flux:callout.text>{{ __('Email verified. Choose a password to finish.') }}</flux:callout.text>
                </flux:callout>

                <flux:input wire:model="password" type="password" viewable required autofocus autocomplete="new-password"
                    :label="__('New password')"
                    :description:trailing="__('At least 8 characters, including one uppercase letter and one number.')" />

                <flux:input wire:model="password_confirmation" type="password" viewable required autocomplete="new-password"
                    :label="__('Confirm password')"
                    :placeholder="__('Re-enter your password')" />

                <flux:checkbox wire:model="remember" :label="__('Remember me')" />

                <flux:button type="submit" variant="primary" class="w-full">{{ __('Save & sign in') }}</flux:button>
            </form>
        @endif
    </div>
</div>
