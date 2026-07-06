<div class="max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14 mx-auto">
    <!-- Welcome Section -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
            Welcome, {{ $studentName }}!
        </h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Track your enrolled subjects and evaluation progress
        </p>
    </div>

    <!-- Semester Banner -->
    @if($currentSemester)
    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between bg-gradient-to-r from-purple-600 to-indigo-600 text-white rounded-xl p-6 shadow-lg">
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
                    <p class="text-purple-100 text-sm">
                        Term {{ $currentSemester->term }} •
                        {{ \Carbon\Carbon::parse($currentSemester->start_date)->format('M j') }} -
                        {{ \Carbon\Carbon::parse($currentSemester->end_date)->format('M j, Y') }} •
                        Evaluation Period
                    </p>
                </div>
            </div>
            <div class="mt-4 sm:mt-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-purple-500/20 text-purple-100">
                    <span class="w-2 h-2 bg-purple-400 rounded-full mr-2"></span>
                    Current Semester
                </span>
            </div>
        </div>
    </div>
    @endif

     <!-- Quick Actions Section -->
    @if($pendingEvaluations > 0)
    <div class="mb-8">
        <div class="bg-gradient-to-r from-orange-500 to-red-500 rounded-xl p-6 shadow-lg">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="text-white mb-4 sm:mb-0">
                    <h3 class="text-lg font-bold mb-1">You have {{ $pendingEvaluations }} {{ Str::plural('evaluation', $pendingEvaluations) }} pending</h3>
                    <p class="text-sm text-orange-100">Complete your lecturer evaluations to help improve teaching quality</p>
                </div>
                <a href="{{ route('student.evaluatelist') }}"
                   class="inline-flex items-center justify-center px-6 py-3 bg-white text-orange-600 font-semibold rounded-lg hover:bg-orange-50 transition-colors shadow-lg">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Evaluate Now
                </a>
            </div>
        </div>
    </div>
    @endif

    <!-- Main Stats Grid -->
    <div class="mb-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Enrolled Subjects Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Enrolled Subjects
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($enrolledSubjects) }}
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

            <!-- Evaluations Completed Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Evaluations Completed
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($evaluationsCompleted) }}
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-green-600 text-white rounded-full dark:bg-green-900 dark:text-green-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Lecturer evaluations done</span>
                </div>
            </div>

            <!-- Pending Evaluations Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Pending Evaluations
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ number_format($pendingEvaluations) }}
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-orange-600 text-white rounded-full dark:bg-orange-900 dark:text-orange-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                @if($pendingEvaluations > 0)
                    <a href="{{ route('student.evaluatelist') }}"
                       class="py-3 px-4 md:px-5 inline-flex justify-between items-center text-sm border-t border-gray-200 hover:bg-gray-50 focus:outline-hidden focus:bg-gray-50 rounded-b-xl dark:border-neutral-800 dark:hover:bg-neutral-800 dark:focus:bg-neutral-800"
                       style="color: var(--skydash-primary-600);">
                        Start Evaluating
                        <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </a>
                @else
                    <div class="py-3 px-4 md:px-5 text-sm text-green-600 dark:text-green-400 border-t border-gray-200 dark:border-neutral-800">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span class="text-xs font-medium">All evaluations complete!</span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Evaluation Progress Card -->
            <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                <div class="p-4 md:p-5 flex justify-between gap-x-3">
                    <div>
                        <p class="text-xs uppercase text-gray-500 dark:text-neutral-500">
                            Evaluation Progress
                        </p>
                        <div class="mt-1 flex items-center gap-x-2">
                            <h3 class="text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200">
                                {{ $evaluationProgress }}%
                            </h3>
                        </div>
                    </div>
                    <div class="shrink-0 flex justify-center items-center size-11 bg-purple-600 text-white rounded-full dark:bg-purple-900 dark:text-purple-200">
                        <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="py-3 px-4 md:px-5 text-sm text-gray-600 border-t border-gray-200 dark:border-neutral-800 dark:text-neutral-400">
                    <span class="text-xs">Overall completion rate</span>
                </div>
            </div>
        </div>
    </div>


    <!-- Progress and Summary Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Evaluation Progress Card -->
        <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-neutral-800">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Evaluation Progress</h3>
                <p class="text-sm text-gray-600 dark:text-neutral-400">Your lecturer evaluation completion status</p>
            </div>

            <div class="p-6">
                @if($enrolledSubjects > 0)
                    <!-- Progress Bar -->
                    <div class="mb-6">
                        <div class="flex justify-between text-sm font-medium text-gray-900 dark:text-white mb-2">
                            <span>Progress</span>
                            <span>{{ $evaluationsCompleted }}/{{ $enrolledSubjects }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                            <div class="bg-purple-600 h-2.5 rounded-full transition-all duration-300" style="width: {{ $evaluationProgress }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $evaluationProgress }}% Complete</p>
                    </div>

                    <!-- Status Summary -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between py-2 px-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-2 h-2 bg-green-500 rounded-full mr-3"></div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">Completed</span>
                            </div>
                            <span class="text-sm font-bold text-green-600 dark:text-green-400">{{ $evaluationsCompleted }}</span>
                        </div>

                        @if($pendingEvaluations > 0)
                        <div class="flex items-center justify-between py-2 px-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-2 h-2 bg-orange-500 rounded-full mr-3"></div>
                                <span class="text-sm font-medium text-gray-900 dark:text-white">Pending</span>
                            </div>
                            <span class="text-sm font-bold text-orange-600 dark:text-orange-400">{{ $pendingEvaluations }}</span>
                        </div>
                        @endif
                    </div>

                    @if($pendingEvaluations > 0)
                    <div class="mt-6 p-4 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-orange-600 dark:text-orange-400 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                            <div>
                                <p class="text-sm font-medium text-orange-800 dark:text-orange-200">Action Required</p>
                                <p class="text-xs text-orange-700 dark:text-orange-300 mt-1">You have {{ $pendingEvaluations }} {{ Str::plural('evaluation', $pendingEvaluations) }} pending completion.</p>
                            </div>
                        </div>
                    </div>
                    @endif
                @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C20.832 18.477 19.246 18 17.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Enrolled Subjects</h4>
                        <p class="text-gray-600 dark:text-gray-400 text-sm">You are not enrolled in any subjects this semester</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Evaluation Summary Card -->
        <div class="flex flex-col bg-white border border-gray-200 shadow-2xs rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-neutral-800">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Semester Overview</h3>
                <p class="text-sm text-gray-600 dark:text-neutral-400">Your academic status at a glance</p>
            </div>

            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between py-3 px-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-blue-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Enrolled Subjects</span>
                        </div>
                        <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ $enrolledSubjects }}</span>
                    </div>

                    <div class="flex items-center justify-between py-3 px-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-green-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Evaluations Done</span>
                        </div>
                        <span class="text-sm font-bold text-green-600 dark:text-green-400">{{ $evaluationsCompleted }}</span>
                    </div>

                    <div class="flex items-center justify-between py-3 px-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-2 h-2 bg-purple-500 rounded-full mr-3"></div>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">Completion Rate</span>
                        </div>
                        <span class="text-sm font-bold text-purple-600 dark:text-purple-400">{{ $evaluationProgress }}%</span>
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

                @if($enrolledSubjects > 0 && $evaluationProgress == 100)
                <div class="mt-6 p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-400 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-green-800 dark:text-green-200">All Evaluations Complete!</p>
                            <p class="text-xs text-green-700 dark:text-green-300 mt-1">You have completed all lecturer evaluations for this semester.</p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
