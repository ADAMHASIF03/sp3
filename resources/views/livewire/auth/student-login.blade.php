<div class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-12 dark:bg-neutral-950">
    <div class="w-full max-w-md">
        <div class="skydash-card">
            <div class="mb-6 text-center">
                <h1 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Student Login</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-neutral-400">Sign in with your matric number to submit evaluations.</p>
            </div>

            @if (session('success'))
                <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-200">
                    {{ session('success') }}
                </div>
            @endif

            {{-- STEP 1: matric --}}
            @if ($step === 1)
                <form wire:submit="findMatric" class="space-y-4">
                    <div>
                        <label class="skydash-label" for="matric">Matric Number</label>
                        <input type="text" id="matric" wire:model="matric" class="skydash-input" placeholder="e.g. 23BE02223" autofocus>
                        @error('matric') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                        <span wire:loading.remove wire:target="findMatric">Continue</span>
                        <span wire:loading wire:target="findMatric">Checking…</span>
                    </button>
                </form>

            {{-- STEP 2: password --}}
            @else
                <p class="mb-4 text-sm text-gray-600 dark:text-neutral-400">
                    Matric: <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $matric }}</span>
                </p>

                @if ($needsActivation)
                    <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-200">
                        First time here? Set a password you'll remember for future evaluations.
                    </div>

                    <form wire:submit="activate" class="space-y-4">
                        <div>
                            <label class="skydash-label" for="password">New Password</label>
                            <input type="password" id="password" wire:model="password" class="skydash-input" placeholder="At least 6 characters">
                            @error('password') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="skydash-label" for="password_confirmation">Confirm Password</label>
                            <input type="password" id="password_confirmation" wire:model="password_confirmation" class="skydash-input" placeholder="Re-type your password">
                        </div>
                        <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                            <span wire:loading.remove wire:target="activate">Activate &amp; Login</span>
                            <span wire:loading wire:target="activate">Setting up…</span>
                        </button>
                    </form>
                @else
                    <form wire:submit="login" class="space-y-4">
                        <div>
                            <label class="skydash-label" for="password">Password</label>
                            <input type="password" id="password" wire:model="password" class="skydash-input" placeholder="Your password" autofocus>
                            @error('password') <span class="mt-1 block text-sm text-red-500">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                            <span wire:loading.remove wire:target="login">Login</span>
                            <span wire:loading wire:target="login">Signing in…</span>
                        </button>
                    </form>
                @endif

                <button type="button" wire:click="backToMatric" class="mt-4 text-sm text-purple-600 hover:text-purple-800">
                    ← Use a different matric number
                </button>
            @endif
        </div>
    </div>
</div>
