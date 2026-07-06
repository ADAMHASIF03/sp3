<div class="border border-gray-200 bg-white transition-colors duration-200 dark:border-neutral-700 dark:bg-neutral-900">
	{{-- Header Section --}}
	<div class="mb-6">
		<div
			class="rounded-lg border border-gray-200 bg-white p-6 shadow transition-colors duration-200 dark:border-neutral-700 dark:bg-neutral-900">
			<div class="flex items-center justify-between">
				<div>
					<h1 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Evaluation Results </h1>
					<p class="text-sm text-gray-600 dark:text-neutral-400">
						{{ $subjectInfo->subject_name ?? "Subject" }} - {{ $subjectInfo->subject_code ?? "" }}
					</p>
					<p class="text-sm text-gray-600 dark:text-neutral-400">
						Current Semester
						{{ $semesterInfo ? "(Term {$semesterInfo->term}, {$semesterInfo->academic_year})" : "— no current semester" }}
					</p>
				</div>
				<button type="button" wire:click="exportToPdf"
					class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-4 py-2 text-white transition-colors duration-200 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600">

					<!-- Spinner only while loading -->
					<svg wire:loading wire:target="exportToPdf" class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg"
						fill="none" viewBox="0 0 24 24">
						<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
						<path class="opacity-75" fill="currentColor"
							d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
						</path>
					</svg>

					<!-- Text swaps between states -->
					<span>
						<span wire:loading.remove wire:target="exportToPdf">Export Report</span>
						<span wire:loading wire:target="exportToPdf">Generating...</span>
					</span>
				</button>

			</div>
		</div>
	</div>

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
                        <p class="text-sm opacity-90">Total Respondents</p>
                        <p class="text-3xl font-bold">{{ $overallStats['total_students'] ?? 0 }}</p>


                        <div class="h-12 w-px bg-white opacity-30"></div>
                        <p class="text-sm opacity-90">Response Rate</p>
                        <p class="text-3xl font-bold">{{ $this->getResponseRate() }}%</p>


                        <div class="h-12 w-px bg-white opacity-30"></div>
                        <p class="text-sm opacity-90">Grade</p>
                        <p class="text-3xl font-bold">{{ $this->getScoreGrade($overallStats['overall_average'] ?? 0) }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="mb-1 text-sm opacity-90">Performance Level</p>
                <span
                    class="{{ $this->getPerformanceColor($overallStats['total_score'] ?? 0) }} inline-flex items-center rounded-full bg-white bg-opacity-20 px-4 py-2 text-lg font-bold backdrop-blur-sm">
                    {{ $this->getPerformanceGrade($overallStats['total_score'] ?? 0) }}
                </span>
            </div>
        </div>
	</div>

	{{-- Questions Performance Chart --}}
	<div
		class="mb-6 rounded-lg border border-gray-200 bg-gray-50 p-6 shadow transition-colors duration-200 dark:divide-neutral-700 dark:border-neutral-700 dark:bg-neutral-800">
		<div class="mb-4">
			<h3 class="text-lg font-medium text-gray-900 dark:text-white">Questions Performance Overview</h3>
			<p class="text-sm text-gray-600 dark:text-gray-400">Average scores for each evaluation question</p>
		</div>
		<div class="relative" style="height: 400px;">
			<canvas id="questionsChart"></canvas>
		</div>
	</div>

	{{-- Questions Evaluation Table --}}
	<div class="overflow-hidden rounded-lg bg-white shadow transition-colors duration-200 dark:bg-neutral-900">
		<div class="border border-gray-200 px-6 py-4 dark:border-neutral-700">
			<h3 class="text-lg font-medium text-gray-900 dark:text-white">Question-by-Question Analysis</h3>
		</div>

		<div class="overflow-x-auto">
			<table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
				<thead
					class="border border-gray-200 bg-gray-50 dark:divide-neutral-700 dark:border-neutral-700 dark:bg-neutral-800">
					<tr>
						<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
							Question
						</th>
						<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
							Average Score
						</th>
						<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
							Responses
						</th>
						<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
							Performance
						</th>
						<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
							Grade
						</th>
					</tr>
				</thead>
				<tbody
					class="rounded-lg border border-gray-200 bg-white p-6 shadow transition-colors duration-200 dark:border-neutral-700 dark:bg-neutral-900">
					@foreach ($evaluationSummary as $question)
						<tr class="transition-colors duration-200 hover:bg-gray-50 dark:hover:bg-gray-700">
							<td class="px-6 py-4">
								<div class="flex items-start">
									<span
										class="mr-3 mt-0.5 inline-flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-medium text-gray-600 dark:bg-gray-600 dark:text-gray-300">
										{{ $question->order_no }}
									</span>
									<p class="text-sm leading-relaxed text-gray-900 dark:text-gray-100">
										 {!! nl2br(e($question->question_text)) !!}
									</p>
								</div>
							</td>
							<td class="whitespace-nowrap px-6 py-4">
								<div class="text-sm">
									<span class="{{ $this->getScoreColor($question->avg_score) }} text-lg font-semibold">
										{{ number_format($question->avg_score, 2) }}
									</span>
									<span class="text-gray-500 dark:text-gray-400">/5.00</span>
								</div>
							</td>
							<td class="whitespace-nowrap px-6 py-4">
								<span
									class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:bg-gray-600 dark:text-gray-200">
									{{ $question->total_responses }} responses
								</span>
							</td>
							<td class="whitespace-nowrap px-6 py-4">
								<div class="h-2 w-full rounded-full bg-gray-200 dark:bg-gray-700">
									<div class="h-2 rounded-full bg-gradient-to-r from-red-500 via-yellow-500 to-green-500"
										style="width: {{ ($question->avg_score / 5) * 100 }}%"></div>
								</div>
								<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
									{{ number_format(($question->avg_score / 5) * 100, 1) }}% of max score
								</p>
							</td>
							<td class="whitespace-nowrap px-6 py-4">
								<span
									class="@if ($question->avg_score >= 4.0) bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100
                                @elseif($question->avg_score >= 3.0) bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100
                                @else bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100 @endif inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
									{{ $this->getScoreGrade($question->avg_score) }}
								</span>
							</td>
						</tr>
					@endforeach
				</tbody>
			</table>
		</div>

		@if (count($evaluationSummary) === 0)
			<div class="py-12 text-center">
				<svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24"
					stroke="currentColor">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
						d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
					</path>
				</svg>
				<h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">No evaluations found</h3>
				<p class="mt-1 text-sm text-gray-500 dark:text-gray-400">There are no student evaluations for this subject yet.</p>
			</div>
		@endif
	</div>
</div>

{{-- Load Chart.js only for this page --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Get evaluation data from Livewire
		const evaluationData = @json($evaluationSummary);

		if (!evaluationData || evaluationData.length === 0) {
			return; // Don't render chart if no data
		}

		// Prepare chart data
		const labels = evaluationData.map(item => `Q${item.order_no}`);
		const scores = evaluationData.map(item => parseFloat(item.avg_score));

		// Color coding based on score
		const backgroundColors = scores.map(score => {
			if (score >= 4.0) return 'rgba(34, 197, 94, 0.8)'; // Green
			if (score >= 3.0) return 'rgba(245, 158, 11, 0.8)'; // Yellow
			return 'rgba(239, 68, 68, 0.8)'; // Red
		});

		const borderColors = scores.map(score => {
			if (score >= 4.0) return 'rgba(34, 197, 94, 1)';
			if (score >= 3.0) return 'rgba(245, 158, 11, 1)';
			return 'rgba(239, 68, 68, 1)';
		});

		// Check if dark mode is active
		const isDarkMode = document.documentElement.classList.contains('dark');
		const textColor = isDarkMode ? '#e5e7eb' : '#374151';
		const gridColor = isDarkMode ? 'rgba(75, 85, 99, 0.3)' : 'rgba(156, 163, 175, 0.3)';

		// Create the chart
		const ctx = document.getElementById('questionsChart').getContext('2d');
		const questionsChart = new Chart(ctx, {
			type: 'bar',
			data: {
				labels: labels,
				datasets: [{
					label: 'Average Score',
					data: scores,
					backgroundColor: backgroundColors,
					borderColor: borderColors,
					borderWidth: 2,
					borderRadius: 6,
					borderSkipped: false,
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: {
					legend: {
						display: false
					},
					tooltip: {
						backgroundColor: isDarkMode ? 'rgba(17, 24, 39, 0.9)' : 'rgba(255, 255, 255, 0.9)',
						titleColor: textColor,
						bodyColor: textColor,
						borderColor: isDarkMode ? 'rgba(75, 85, 99, 0.5)' : 'rgba(156, 163, 175, 0.5)',
						borderWidth: 1,
						callbacks: {
							title: function(context) {
								const index = context[0].dataIndex;
								return `Question ${evaluationData[index].order_no}`;
							},
							label: function(context) {
								return `Average Score: ${context.parsed.y.toFixed(2)}/5.00`;
							},
							afterLabel: function(context) {
								const index = context.dataIndex;
								return `Responses: ${evaluationData[index].total_responses}`;
							}
						}
					}
				},
				scales: {
					y: {
						beginAtZero: true,
						max: 5,
						ticks: {
							stepSize: 0.5,
							color: textColor,
							font: {
								size: 12
							}
						},
						grid: {
							color: gridColor,
							lineWidth: 1
						},
						title: {
							display: true,
							text: 'Average Score',
							color: textColor,
							font: {
								size: 14,
								weight: 'bold'
							}
						}
					},
					x: {
						ticks: {
							color: textColor,
							font: {
								size: 12
							}
						},
						grid: {
							color: gridColor,
							lineWidth: 1
						},
						title: {
							display: true,
							text: 'Questions',
							color: textColor,
							font: {
								size: 14,
								weight: 'bold'
							}
						}
					}
				},
				interaction: {
					intersect: false,
					mode: 'index'
				},
				animation: {
					duration: 0,
					easing: 'easeInOutQuart'
				}
			}
		});

		// Update chart colors when theme changes (if you have theme switching)
		function updateChartColors() {
			const newIsDarkMode = document.documentElement.classList.contains('dark');
			const newTextColor = newIsDarkMode ? '#e5e7eb' : '#374151';
			const newGridColor = newIsDarkMode ? 'rgba(75, 85, 99, 0.3)' : 'rgba(156, 163, 175, 0.3)';

			questionsChart.options.scales.y.ticks.color = newTextColor;
			questionsChart.options.scales.x.ticks.color = newTextColor;
			questionsChart.options.scales.y.grid.color = newGridColor;
			questionsChart.options.scales.x.grid.color = newGridColor;
			questionsChart.options.scales.y.title.color = newTextColor;
			questionsChart.options.scales.x.title.color = newTextColor;

			questionsChart.update();
		}

		// Listen for theme changes (optional - if your app has theme switching)
		if (typeof window.addEventListener !== 'undefined') {
			window.addEventListener('themeChanged', updateChartColors);
		}
	});
</script>
