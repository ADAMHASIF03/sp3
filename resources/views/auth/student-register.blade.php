<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Registration</title>
    {{-- Include your app.css for skydash theme and Tailwind --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Inline skydash variables in case CSS isn't loaded */
        :root {
            --skydash-primary-50: #eef2ff;
            --skydash-primary-600: #4b49ac;
            --skydash-row-border: rgba(17, 24, 39, 0.06);
        }
        .dark {
            --skydash-primary-50: rgba(155, 152, 255, 0.12);
            --skydash-primary-600: #9b98ff;
            --skydash-row-border: rgba(255, 255, 255, 0.08);
        }
    </style>
</head>
<body class="min-h-screen antialiased" style="background: var(--skydash-primary-50);">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">

            {{-- Logo Section --}}
            <div class="text-center">
                <div class="flex justify-center mb-6">
                    <svg viewBox="0 0 128 128" fill="none" xmlns="http://www.w3.org/2000/svg" class="h-16 w-16" style="color: var(--skydash-primary-600);">
                        {{-- Evaluation SVG --}}
                        <path d="M17.2883 44.9908C16.9366 43.9437 17.5004 42.8098 18.5475 42.4581L61.6601 27.9784C62.7072 27.6267 63.8411 28.1904 64.1928 29.2375L83.0834 85.4834C83.4351 86.5304 82.8713 87.6644 81.8242 88.016L38.7117 102.496C37.6646 102.847 36.5306 102.284 36.179 101.237L17.2883 44.9908Z" fill="currentColor" class="text-gray-600 dark:text-gray-400"/>
                        <path d="M12.3406 42.5168C11.9889 41.4697 12.5526 40.3358 13.5997 39.9841L56.7123 25.5044C57.7594 25.1527 58.8933 25.7164 59.245 26.7635L78.1357 83.0094C78.4873 84.0564 77.9236 85.1904 76.8765 85.542L33.7639 100.022C32.7168 100.373 31.5829 99.8097 31.2312 98.7626L12.3406 42.5168Z" fill="white"/>
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M12.963 38.0882L56.0756 23.6084C58.1697 22.9051 60.4376 24.0326 61.1409 26.1268L80.0316 82.3726C80.7349 84.4668 79.6074 86.7346 77.5133 87.438L34.4007 101.918C32.3065 102.621 30.0386 101.494 29.3353 99.3994L10.4446 43.1535C9.7413 41.0594 10.8688 38.7915 12.963 38.0882Z" fill="currentColor"/>
                        <path d="M68.0381 29.211C68.3291 28.1454 69.4288 27.5175 70.4944 27.8085L114.367 39.7904C115.432 40.0814 116.06 41.1811 115.769 42.2466L100.137 99.4838C99.8465 100.549 98.7467 101.177 97.6812 100.886L53.8087 88.9044C52.7432 88.6134 52.1153 87.5137 52.4063 86.4482L68.0381 29.211Z" fill="white"/>
                        <path d="M97.182 61.0541C98.0538 60.5564 98.357 59.4462 97.8592 58.5744C97.3615 57.7026 96.2513 57.3994 95.3795 57.8972L84.6953 63.9974C83.7361 64.5451 82.5145 64.2115 81.9668 63.2523L78.5471 57.2629C78.0494 56.3911 76.9392 56.0879 76.0674 56.5857C75.1957 57.0834 74.8925 58.1936 75.3902 59.0654L79.8003 66.7894L81.5985 69.9488L84.7613 68.1514L97.182 61.0541Z" fill="currentColor" class="text-green-600 dark:text-green-400"/>
                    </svg>
                </div>
                <h2 class="skydash-card-title text-3xl mb-2">
                    Complete Your Registration
                </h2>
                <p class="skydash-card-sub">
                    Welcome to University System
                </p>
            </div>

            {{-- Main Card --}}
            <div class="skydash-card">
                {{-- Invitation Details Card --}}
                <div class="mb-6 p-4 rounded-lg" style="background: var(--skydash-primary-50); border: 1px solid var(--skydash-primary-600); border-opacity: 0.2;">
                    <h3 class="text-lg font-medium mb-3" style="color: var(--skydash-primary-600);">Your Details</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Name:</span>
                            <span class="text-gray-900 dark:text-gray-100">{{ $invitation->full_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Student Email:</span>
                            <span class="text-gray-900 dark:text-gray-100">{{ $invitation->institutional_email }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Matric Number:</span>
                            <span class="text-gray-900 dark:text-gray-100">{{ $invitation->matric_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-medium text-gray-700 dark:text-gray-300">Course:</span>
                            <span class="text-gray-900 dark:text-gray-100">{{ $invitation->courses->courses_name ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>

                {{-- Registration Form --}}
                <form method="POST" action="{{ route('student.register.complete', $invitation->token) }}" class="space-y-6">
                    @csrf

                    {{-- Password Field --}}
                    <div class="skydash-field-group">
                        <label class="skydash-label">Create Password</label>
                        <div class="relative">
                            <div class="skydash-field-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </div>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                class="skydash-input skydash-input--with-icon skydash-input--with-clear @error('password') skydash-select--error @enderror"
                                placeholder="Enter your password"
                            />
                            <button type="button"
                                    class="skydash-clear"
                                    onclick="togglePasswordVisibility('password', 'eye1-closed', 'eye1-open')"
                                    tabindex="-1">
                                <svg id="eye1-closed" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"/>
                                </svg>
                                <svg id="eye1-open" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-sm mt-1" style="color: #ef4444;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirm Password Field --}}
                    <div class="skydash-field-group">
                        <label class="skydash-label">Confirm Password</label>
                        <div class="relative">
                            <div class="skydash-field-icon">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                class="skydash-input skydash-input--with-icon skydash-input--with-clear"
                                placeholder="Confirm your password"
                            />
                            <button type="button"
                                    class="skydash-clear"
                                    onclick="togglePasswordVisibility('password_confirmation', 'eye2-closed', 'eye2-open')"
                                    tabindex="-1">
                                <svg id="eye2-closed" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.878 9.878L3 3m6.878 6.878L21 21"/>
                                </svg>
                                <svg id="eye2-open" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Terms and Conditions --}}
                    <div class="flex items-start">
                        <input
                            id="terms"
                            name="terms"
                            type="checkbox"
                            required
                            class="skydash-checkbox h-4 w-4 mt-1 @error('terms') border-red-500 @enderror"
                        />
                        <label for="terms" class="ml-3 text-sm text-gray-700 dark:text-gray-300">
                            I agree to the
                            <a href="#" class="font-medium hover:opacity-80" style="color: var(--skydash-primary-600);">
                                Terms and Conditions
                            </a>
                            and understand that my account will be used for lecturer evaluation purposes.
                        </label>
                    </div>
                    @error('terms')
                        <p class="text-sm" style="color: #ef4444;">{{ $message }}</p>
                    @enderror

                    {{-- Submit Button --}}
                    <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Complete Registration
                    </button>

                    {{-- Expiry Warning --}}
                    <div class="p-3 rounded-lg" style="background: #fef3c7; border: 1px solid #f59e0b;">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 mt-0.5 mr-3" style="color: #d97706;" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-sm" style="color: #92400e;">
                                <strong>Important:</strong> This invitation expires on
                                <strong>{{ $invitation->expires_at->format('M d, Y \a\t g:i A') }}</strong>
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility(fieldId, eyeClosedId, eyeOpenId) {
            const passwordField = document.getElementById(fieldId);
            const eyeClosed = document.getElementById(eyeClosedId);
            const eyeOpen = document.getElementById(eyeOpenId);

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
</body>
</html>
