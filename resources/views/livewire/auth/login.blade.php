{{-- Replace your entire login blade content with this --}}
<div class="flex flex-col gap-6">
    {{-- Header using skydash styling --}}
    <div class="text-center">
        <h1 class="skydash-card-title text-2xl mb-2">
            {{ __('Log in to your account') }}
        </h1>
        <p class="skydash-card-sub">
            {{ __('Enter your email and password below to log in') }}
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="login" class="flex flex-col gap-6">
        <!-- Email Address using your skydash-input -->
        <div class="skydash-field-group">
            <label class="skydash-label">{{ __('Email address') }}</label>
            <div class="relative">
                <div class="skydash-field-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                    </svg>
                </div>
                <input
                    wire:model="email"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="email@example.com"
                    class="skydash-input skydash-input--with-icon"
                />
            </div>
            @error('email')
                <p class="text-sm mt-1" style="color: #ef4444;">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password using your skydash-input -->
        <div class="skydash-field-group">
            <div class="relative">
                <div class="skydash-field-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <input
                    wire:model="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="{{ __('Password') }}"
                    class="skydash-input skydash-input--with-icon skydash-input--with-clear"
                    id="password-field"
                />
                {{-- Password visibility toggle --}}
                <button type="button"
                        class="skydash-clear"
                        onclick="togglePasswordVisibility()"
                        tabindex="-1">
                    <svg id="eye-closed" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"/>
                    </svg>
                    <svg id="eye-open" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="text-sm mt-1" style="color: #ef4444;">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me using your skydash checkbox -->
        <div class="flex items-center">
            <input
                wire:model="remember"
                id="remember"
                type="checkbox"
                class="skydash-checkbox h-4 w-4 rounded border-gray-300 focus:ring-2"
            />
            <label for="remember" class="ml-2 text-sm text-gray-700 dark:text-gray-300">
                {{ __('Remember me') }}
            </label>
        </div>

        <!-- Submit Button using your skydash button -->
        <div class="flex items-center justify-end">
            <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                {{ __('Log in') }}
            </button>
        </div>
    </form>
</div>

<script>
function togglePasswordVisibility() {
    const passwordField = document.getElementById('password-field');
    const eyeClosed = document.getElementById('eye-closed');
    const eyeOpen = document.getElementById('eye-open');

    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        eyeClosed.classList.add('hidden');
        eyeOpen.classList.remove('hidden');
    } else {
        passwordField.type = 'password';
        eyeClosed.classList.remove('hidden');
        eyeOpen.classList.add('hidden');
    }
}
</script>
