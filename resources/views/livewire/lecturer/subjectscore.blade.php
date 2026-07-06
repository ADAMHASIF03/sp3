{{-- Overall Performance Summary --}}
<div class="mb-6 rounded-lg bg-gradient-to-r from-blue-500 to-purple-600 p-6 text-white dark:from-blue-600 dark:to-purple-700">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="mb-2 text-2xl font-bold">Overall Performance Assessment</h2>
            <div class="flex items-center space-x-4">
                <p class="text-sm opacity-90">Total Score</p>
                <p class="text-3xl font-bold">{{ $overallStats['total_score'] ?? 0 }}</p>

                <div class="h-12 w-px bg-white opacity-30"></div>
                <p class="text-sm opacity-90">Total Questions</p>
                <p class="text-3xl font-bold">12</p>

                <div class="h-12 w-px bg-white opacity-30"></div>
                <p class="text-sm opacity-90">Average Score</p>
                <p class="text-3xl font-bold">{{ number_format($overallStats['overall_average'] ?? 0, 2) }}</p>

                <div class="h-12 w-px bg-white opacity-30"></div>

                {{-- 👇 UPDATED: Show X/Y format for respondents --}}
                <p class="text-sm opacity-90">Total Respondents</p>
                <p class="text-3xl font-bold">
                    {{ $overallStats['total_students'] ?? 0 }}
                    <span class="text-lg opacity-75">/ {{ $overallStats['enrolled_students'] ?? 0 }}</span>
                </p>

                <div class="h-12 w-px bg-white opacity-30"></div>
                <p class="text-sm opacity-90">Response Rate</p>
                <p class="text-3xl font-bold">{{ $this->getResponseRate() }}%</p>

                <div class="h-12 w-px bg-white opacity-30"></div>
                <p class="text-sm opacity-90">Grade</p>
                <p class="text-3xl font-bold">{{ $this->getScoreGrade($overallStats['overall_average'] ?? 0) }}</p>
            </div>
        </div>

        {{-- 👇 UPDATED: Show "No Respondents Yet" if no one has evaluated --}}
        <div class="text-right">
            <p class="mb-1 text-sm opacity-90">Performance Level</p>

            @if(($overallStats['total_students'] ?? 0) === 0)
                {{-- No respondents yet --}}
                <span class="inline-flex items-center gap-2 rounded-full bg-white bg-opacity-20 px-4 py-2 text-lg font-bold backdrop-blur-sm text-black">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    No Respondents Yet
                </span>
                <p class="mt-2 text-xs opacity-75">Waiting for student evaluations</p>
            @else
                {{-- Normal performance grade --}}
                <span class="{{ $this->getPerformanceColor($overallStats['total_score'] ?? 0) }} inline-flex items-center rounded-full bg-white bg-opacity-20 px-4 py-2 text-lg font-bold backdrop-blur-sm">
                    {{ $this->getPerformanceGrade($overallStats['total_score'] ?? 0) }}
                </span>
            @endif
        </div>
    </div>
</div>
