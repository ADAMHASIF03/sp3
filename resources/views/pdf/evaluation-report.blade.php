<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Evaluation Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            -webkit-print-color-adjust: exact;
            font-size: 12px;
        }

        @media print {
            .no-print { display: none !important; }
            .page-break { page-break-after: always; }
            .avoid-break { page-break-inside: avoid; }
        }

        /* Compact chart styling */
        .chart-container {
            height: auto; /* Remove fixed 200px height */
            display: flex;
            align-items: end;
            justify-content: space-around;
            padding: 0; /* Remove padding to use absolute positioning */
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .professional-gradient {
            background: linear-gradient(135deg, #1e293b 0%, #334155 50%, #475569 100%);
        }

        /* Compact table styling */
        .compact-table th, .compact-table td {
            padding: 8px 12px;
            font-size: 11px;
        }

        .stats-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
        }



    </style>
</head>

<body class="bg-slate-50">
    <div class="mx-auto max-w-6xl bg-white shadow-2xl">

        {{-- Compact Header --}}
        <div class="professional-gradient px-8 py-6 text-white">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <div class="mb-1 text-xs font-medium uppercase tracking-wider text-slate-300">Academic Assessment Report</div>
                    <h1 class="mb-2 text-2xl font-bold tracking-tight">Lecturer Evaluation Analysis</h1>
                    <div class="space-y-1 text-slate-200">
                        <p class="text-base font-semibold">{{ $lecturername ?? 'Dr. Example Professor' }}</p>
                        <p class="text-sm">{{ $subjectInfo->subject_name ?? 'Advanced Computer Science' }} - {{ $subjectInfo->subject_code ?? 'CS401' }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="rounded-lg bg-white/10 p-3 backdrop-blur-sm">
                        <div class="text-xs font-medium text-slate-300">Academic Period</div>
                        <div class="text-sm font-semibold">
                            {{ $semesterInfo ? "Term {$semesterInfo->term}, {$semesterInfo->academic_year}" : 'Current Semester' }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            Generated: {{ now()->format('M d, Y') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $totalScore = $overallStats['total_score'] ?? 0;
            $performanceGrade = '';
            $performanceColor = '';
            if ($totalScore >= 60) {
                $performanceGrade = 'Cemerlang';
                $performanceColor = 'text-green-600';
            } elseif ($totalScore >= 48) {
                $performanceGrade = 'Amat Baik';
                $performanceColor = 'text-blue-600';
            } elseif ($totalScore >= 36) {
                $performanceGrade = 'Sederhana';
                $performanceColor = 'text-yellow-600';
            } else {
                $performanceGrade = 'Tidak Memenuhi Piawaian';
                $performanceColor = 'text-red-600';
            }
        @endphp

        <div class="p-6">
           {{-- Compact Executive Summary --}}
            <div class="mb-6 avoid-break">
                <h2 class="mb-3 text-lg font-bold text-slate-800">Executive Summary</h2>
                <div class="grid grid-cols-3 gap-3 justify-items-center">
                    <div class="stats-card rounded-lg p-4 shadow-sm w-full">
                        <div class="text-center">
                            <div class="text-xl font-bold text-slate-800">{{ $overallStats['total_students'] ?? 45 }}</div>
                            <div class="text-xs font-medium text-slate-500">Participants</div>
                            <div class="text-xs text-slate-400">responses</div>
                        </div>
                    </div>
                    <div class="stats-card rounded-lg p-4 shadow-sm w-full">
                        <div class="text-center">
                            <div class="text-xl font-bold text-slate-800">{{ $responseRate ?? 89 }}%</div>
                            <div class="text-xs font-medium text-slate-500">Response Rate</div>
                            <div class="text-xs text-slate-400">participation</div>
                        </div>
                    </div>
                    <div class="stats-card rounded-lg p-4 shadow-sm w-full">
                        <div class="text-center">
                            <div class="text-xl font-bold text-slate-800">{{ $overallGrade ?? 'A-' }}</div>
                            <div class="text-xs font-medium text-slate-500">Overall Grade</div>
                            <div class="text-xs text-slate-400">performance</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section Performance Analysis --}}
            <div class="mb-6 avoid-break">
                <h2 class="mb-3 text-lg font-bold text-slate-800">Section Performance Analysis</h2>
                <div class="grid grid-cols-3 gap-3">
                    @foreach($sectionAverages as $section)
                        @php
                            $sectionColor = '';
                            $sectionBgColor = '';
                            if ($section['average_score'] >= 4.0) {
                                $sectionColor = 'text-green-600';
                                $sectionBgColor = 'bg-green-50';
                            } elseif ($section['average_score'] >= 3.0) {
                                $sectionColor = 'text-blue-600';
                                $sectionBgColor = 'bg-blue-50';
                            } else {
                                $sectionColor = 'text-red-600';
                                $sectionBgColor = 'bg-red-50';
                            }
                        @endphp

                        <div class="stats-card rounded-lg p-4 shadow-sm {{ $sectionBgColor }}">
                            <div class="mb-2">
                                <div class="text-xs font-semibold text-slate-600 mb-1">{{ $section['section_name'] }}</div>
                                <div class="flex items-center justify-between">
                                    <div class="{{ $sectionColor }} text-2xl font-bold">{{ number_format($section['average_score'], 2) }}</div>
                                    <div class="rounded-full bg-white px-2 py-1 text-xs font-bold {{ $sectionColor }} shadow-sm">
                                        {{ $section['grade'] }}
                                    </div>
                                </div>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-xs">
                                <span class="text-slate-500">{{ $section['total_questions'] }} questions</span>
                                <span class="text-slate-400">out of 5.00</span>
                            </div>
                            <div class="mt-2 h-1.5 w-full rounded-full bg-slate-200">
                                <div class="h-1.5 rounded-full {{ $section['average_score'] >= 4.0 ? 'bg-green-500' : ($section['average_score'] >= 3.0 ? 'bg-blue-500' : 'bg-red-500') }}"
                                     style="width: {{ ($section['average_score'] / 5) * 100 }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Compact Performance Assessment --}}
            <div class="mb-6 avoid-break">
                <h2 class="mb-3 text-lg font-bold text-slate-800">Detailed Performance Assessment</h2>
                <div class="rounded-lg border border-slate-200 bg-white shadow-sm">
                    <div class="grid grid-cols-4">
                        <div class="border-r border-slate-200 p-4 text-center">
                            <div class="mb-1 text-xl font-bold text-slate-700">{{ $overallStats['total_score'] ?? 50.4 }}</div>
                            <div class="text-xs font-medium text-slate-500">Total Score</div>
                        </div>
                        <div class="border-r border-slate-200 p-4 text-center">
                            <div class="mb-1 text-xl font-bold text-slate-700">12</div>
                            <div class="text-xs font-medium text-slate-500">Total Questions</div>
                        </div>
                        <div class="border-r border-slate-200 p-4 text-center">
                            <div class="mb-1 text-xl font-bold text-slate-700">
                                {{ number_format($overallStats['overall_average'] ?? 0, 2) }}</div>
                            <div class="text-xs font-medium text-slate-500">Average Score</div>
                        </div>
                        <div class="p-4 text-center">
                            <div class="{{ $performanceColor }} mb-1 text-xl font-bold">{{ $performanceGrade }}</div>
                            <div class="text-xs font-medium text-slate-500">Performance Level</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Compact Chart --}}
            @if(count($evaluationSummary) > 0)
            <div class="mb-6 avoid-break">
                <h2 class="mb-3 text-lg font-bold text-slate-800">Question Performance Analysis</h2>
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="relative" style="height: 280px;"> <!-- Added fixed height container -->
                        <!-- Y-axis labels -->
                        <div style="position: absolute; left: 0; top: 15px; bottom: 50px; width: 30px; display: flex; flex-direction: column; justify-content: space-between; font-size: 9px; color: #64748b; font-weight: 500;">
                            <span>5.0</span>
                            <span>4.0</span>
                            <span>3.0</span>
                            <span>2.0</span>
                            <span>1.0</span>
                            <span>0.0</span>
                        </div>

                        <!-- Grid lines -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #e2e8f0; top: 0%;"></div>      <!-- 5.0 -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #e2e8f0; top: 20%;"></div>     <!-- 4.0 -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #e2e8f0; top: 40%;"></div>     <!-- 3.0 -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #e2e8f0; top: 60%;"></div>     <!-- 2.0 -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #e2e8f0; top: 80%;"></div>     <!-- 1.0 -->
                        <div style="position: absolute; left: 35px; right: 15px; border-top: 1px solid #cbd5e1; top: 100%;"></div>    <!-- 0.0 -->

                        <!-- Chart container -->
                        <div class="chart-container" style="position: absolute; left: 35px; right: 15px; top: 15px; bottom: 50px;">
                            @foreach($evaluationSummary as $question)
                                @php
                                    $barHeight = ($question->avg_score / 5) * 200; // Increased from 160 to 200
                                    if ($question->avg_score >= 4.0) {
                                        $barColor = 'linear-gradient(135deg, #10b981 0%, #059669 100%)';
                                    } elseif ($question->avg_score >= 3.5) {
                                        $barColor = 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)';
                                    } elseif ($question->avg_score >= 3.0) {
                                        $barColor = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)';
                                    } else {
                                        $barColor = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
                                    }
                                @endphp
                                <div style="width: 30px; display: flex; flex-direction: column; align-items: center; position: relative;">
                                    <div style="width: 100%; border-radius: 3px 3px 0 0; position: relative; background: {{ $barColor }}; height: {{ $barHeight }}px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                                        <div style="color: white; font-size: 8px; font-weight: bold; text-align: center; position: absolute; top: -15px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.8); border-radius: 3px; padding: 2px 4px; white-space: nowrap;">
                                            {{ number_format($question->avg_score, 1) }}
                                        </div>
                                    </div>
                                    <div style="margin-top: 5px; font-size: 9px; font-weight: 600; color: #475569; text-align: center;">
                                        Q{{ $question->order_no }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Page break before detailed table --}}
        <div class="page-break"></div>

        <div class="p-6">
            {{-- Optimized Detailed Table --}}
            @if(count($evaluationSummary) > 0)
            <div class="mb-6">
                <h2 class="mb-4 text-lg font-bold text-slate-800">Comprehensive Question Analysis</h2>
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                    <table class="min-w-full compact-table">
                        <thead class="border-b border-slate-200 bg-slate-100">
                            <tr>
                                <th class="text-left text-xs font-semibold uppercase tracking-wide text-slate-600" style="width: 45%;">Question</th>
                                <th class="text-center text-xs font-semibold uppercase tracking-wide text-slate-600" style="width: 15%;">Score</th>
                                <th class="text-center text-xs font-semibold uppercase tracking-wide text-slate-600" style="width: 12%;">Responses</th>
                                <th class="text-center text-xs font-semibold uppercase tracking-wide text-slate-600" style="width: 10%;">Grade</th>
                                <th class="text-center text-xs font-semibold uppercase tracking-wide text-slate-600" style="width: 18%;">Performance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($evaluationSummary as $question)
                                @php
                                    // Grade calculation
                                    $grade = 'F';
                                    $gradeClass = 'bg-red-100 text-red-800';
                                    if ($question->avg_score >= 4.5) {
                                        $grade = 'A';
                                        $gradeClass = 'bg-green-100 text-green-800';
                                    } elseif ($question->avg_score >= 4.0) {
                                        $grade = 'B';
                                        $gradeClass = 'bg-green-100 text-green-800';
                                    } elseif ($question->avg_score >= 3.5) {
                                        $grade = 'B-';
                                        $gradeClass = 'bg-blue-100 text-blue-800';
                                    } elseif ($question->avg_score >= 3.0) {
                                        $grade = 'C';
                                        $gradeClass = 'bg-yellow-100 text-yellow-800';
                                    } elseif ($question->avg_score >= 2.0) {
                                        $grade = 'D';
                                        $gradeClass = 'bg-orange-100 text-orange-800';
                                    }

                                    // Score color
                                    $scoreColor = $question->avg_score >= 4.0 ? 'text-green-600' : ($question->avg_score >= 3.0 ? 'text-blue-600' : 'text-red-600');

                                    // Performance bar
                                    $performanceWidth = ($question->avg_score / 5) * 100;
                                    $performanceColor = $question->avg_score >= 4.0 ? 'bg-green-500' : ($question->avg_score >= 3.0 ? 'bg-blue-500' : 'bg-red-500');

                                    // Performance text
                                    if ($question->avg_score >= 4.0) {
                                        $performanceText = 'Excellent';
                                    } elseif ($question->avg_score >= 3.5) {
                                        $performanceText = 'Very Good';
                                    } elseif ($question->avg_score >= 3.0) {
                                        $performanceText = 'Good';
                                    } elseif ($question->avg_score >= 2.5) {
                                        $performanceText = 'Fair';
                                    } else {
                                        $performanceText = 'Poor';
                                    }
                                @endphp
                                <tr>
                                    <td>
                                        <div class="flex items-start">
                                            <span class="mr-2 mt-0.5 rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Q{{ $question->order_no }}</span>
                                            <p class="text-xs leading-relaxed text-slate-800">{{ $question->question_text }}</p>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="{{ $scoreColor }} text-sm font-bold">{{ number_format($question->avg_score, 2) }}</span>
                                        <div class="text-xs text-slate-500">/5.00</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $question->total_responses }}</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="{{ $gradeClass }} rounded-full px-2 py-1 text-xs font-bold">{{ $grade }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="flex flex-col items-center">
                                            <div class="mb-1 h-2 w-12 rounded-full bg-slate-200">
                                                <div class="{{ $performanceColor }} h-2 rounded-full" style="width: {{ $performanceWidth }}%"></div>
                                            </div>
                                            <span class="text-xs font-medium {{ $scoreColor }}">{{ $performanceText }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- More compact signature section --}}
            <div class="mb-4 mt-6 avoid-break">
                <h3 class="mb-3 text-sm font-bold text-slate-800">Report Authorization</h3>
                <div class="grid grid-cols-2 gap-6">
                    {{-- Prepared by --}}
                    <div class="rounded-lg border border-slate-300 bg-slate-50 p-3">
                        <div class="mb-2 text-center text-xs font-semibold text-slate-600">PREPARED BY</div>
                        <div class="mb-2 h-8 border-b border-slate-300"></div>
                        <div class="text-center">
                            <p class="text-xs font-bold text-slate-800">{{ $lecturername ?? 'Dr. John Smith' }}</p>
                            <p class="text-xs text-slate-600">Subject Lecturer</p>
                            <p class="text-xs text-slate-500">Date: {{ now()->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    {{-- Reviewed by --}}
                    <div class="rounded-lg border border-slate-300 bg-slate-50 p-3">
                        <div class="mb-2 text-center text-xs font-semibold text-slate-600">REVIEWED & APPROVED BY</div>
                        <div class="mb-2 h-8 border-b border-slate-300"></div>
                        <div class="text-center">
                            <p class="text-xs font-bold text-slate-800">_________________________</p>
                            <p class="text-xs text-slate-600">Head of Department</p>
                            <p class="text-xs text-slate-500">Date: _______________</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Compact Footer --}}
        <div class="professional-gradient px-6 py-3 text-center">
            <p class="text-xs text-slate-300">
                <span class="font-semibold">Academic Assessment System</span> • Generated on {{ now()->format('F d, Y \a\t g:i A') }} •
                <span class="text-slate-400">Confidential Report</span>
            </p>
        </div>
    </div>
</body>
</html>
