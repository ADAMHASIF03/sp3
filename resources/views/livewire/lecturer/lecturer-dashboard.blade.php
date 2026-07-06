<div class="max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14 mx-auto">
    <!-- Welcome Section -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
            Welcome, {{ $lecturerName }}!
        </h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Here's an overview of your teaching assignments and students
        </p>
    </div>

    <!-- Semester Banner -->
    @if($currentSemester)
    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between bg-gradient-to-r from-green-600 to-teal-600 text-white rounded-xl p-6 shadow-lg">
            <div class="flex items-center space-x-4">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zM7 10h5v5H7z"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h2 class="text-lg font-semibold">Academic Year {{ $currentSemester->academic_year }}</h2>
                    <p class="text-green-100 text-sm">
                        Term {{ $currentSemester->term }} •
                        {{ \Carbon\Carbon::parse($currentSemester->start_date)->format('M j') }} -
                        {{ \Carbon\Carbon::parse($currentSemester->end_date)->format('M j, Y') }} •
                        Teaching Period
                    </p>
                </div>
            </div>
            <div class="mt-4 sm:mt-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-green-500/20 text-green-100">
                    <span class="w-2 h-2 bg-green-400 rounded-full mr-2"></span>
                    Active Semester
                </span>
            </div>
        </div>
    </div>
    @endif

    <!-- Quick Action Banner (if teaching subjects) -->
    @if($subjectsTeaching > 0)
    <div class="mb-8">
        <div class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl p-6 shadow-lg">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="text-white mb-4 sm:mb-0">
                    <h3 class="text-lg font-bold mb-1">Manage Your Teaching Assignments</h3>
                    <p class="text-sm text-blue-100">View all subjects, track students, and monitor evaluation results</p>
                </div>
                <a href="{{ route('lecturer.teaching-assignment') }}"
                   class="inline-flex items-center justify-center px-6 py-3 bg-white text-blue-600 font-semibold rounded-lg hover:bg-blue-50 transition-colors shadow-lg">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                    View All Assignments
                </a>
            </div>
        </div>
    </div>
    @endif
    <!-- Main Stats Grid -->
    <div class="mb-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Subjects Teaching Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Subjects Teaching
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($subjectsTeaching) }}
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-blue-600 text-white rounded-full dark:bg-blue-900 dark:text-blue-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Current semester</span>
                </div>
            </div>

            <!-- Total Students Taught Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Students Taught
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($totalStudentsTaught) }}
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-green-600 text-white rounded-full dark:bg-green-900 dark:text-green-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Total students</span>
                </div>
            </div>

           <!-- Evaluation Response Rate Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Evaluation Response Rate
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($evaluationResponseRate, 1) }}%
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-purple-600 text-white rounded-full dark:bg-purple-900 dark:text-purple-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Students who completed evaluation</span>
                </div>
            </div>

            <!-- Active Assignments Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Active Teaching Subject
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($activeAssignments) }}
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-orange-600 text-white rounded-full dark:bg-orange-900 dark:text-orange-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Teaching responsibilities</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Teaching Summary Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Current Subjects Card -->
        <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-neutral-800">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Current Subjects</h3>
                <p class="text-sm text-gray-600 dark:text-neutral-400">Subjects you're teaching this semester</p>
            </div>

            <div class="p-6">
                @if($subjectsTeaching > 0)
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C20.832 18.477 19.246 18 17.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">{{ $subjectsTeaching }} {{ Str::plural('Subject', $subjectsTeaching) }}</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">Teaching {{ $totalStudentsTaught }} {{ Str::plural('student', $totalStudentsTaught) }} this semester</p>
                    </div>
                @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C20.832 18.477 19.246 18 17.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Teaching Assignments</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">No subjects assigned for this semester</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Quick Stats Card -->
        <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-neutral-800">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Teaching Overview</h3>
                <p class="text-sm text-gray-600 dark:text-neutral-400">Your semester at a glance</p>
            </div>

            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between py-3 px-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-blue-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Subjects Teaching</span>
                        </div>
                        <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ $subjectsTeaching }}</span>
                    </div>

                    <div class="flex items-center justify-between py-3 px-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-green-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Total Students</span>
                        </div>
                        <span class="text-sm font-bold text-green-600 dark:text-green-400">{{ $totalStudentsTaught }}</span>
                    </div>

                   <div class="flex items-center justify-between py-3 px-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-purple-500 rounded-full mr-3"></div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">Evaluation Response</span>
                        </div>
                        <span class="text-sm font-bold text-purple-600 dark:text-purple-400">{{ number_format($evaluationResponseRate, 1) }}%</span>
                    </div>

                    @if($currentSemester)
                    <div class="flex items-center justify-between py-3 px-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-gray-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Semester Status</span>
                        </div>
                        <span class="text-sm font-bold text-gray-600 dark:text-gray-400">Active</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
