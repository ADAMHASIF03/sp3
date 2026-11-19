<div>
	<!-- Course Info Header -->
	<div class="mx-auto max-w-7xl px-4 py-6">
		<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-800">
			<div class="border-b border-gray-200 bg-white-50 px-4 py-4 dark:border-neutral-700 dark:bg-blue-900/20 sm:px-6">
				<div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
					<div>
						<h2 class="mb-1 text-lg font-semibold text-gray-800 dark:text-neutral-200 sm:text-xl">
							Evaluate Courses
						</h2>
						<p class="text-sm text-gray-600 dark:text-neutral-400">
							Please rate each aspect of the course and teaching
						</p>
					</div>
					<div class="flex flex-col gap-2 text-sm sm:flex-row">
						<div class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-700">
							<span class="font-medium text-gray-700 dark:text-neutral-300">Course ID:</span>
							<span class="text-gray-600 dark:text-neutral-400">{{ $coursescode }}</span>
						</div>
						<div class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-700">
							<span class="font-medium text-gray-700 dark:text-neutral-300">Current Semester:</span>
							<span class="text-gray-600 dark:text-neutral-400">
								Term {{ $currentAcademicSession->term ?? "" }} Year {{ $currentAcademicSession->academic_year ?? "" }}
							</span>
						</div>
					</div>
				</div>

				<!-- Course Details -->
				<div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
					<div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-neutral-600 dark:bg-neutral-700">
						<div class="flex items-center gap-3">
							<div class="flex-shrink-0">
								<svg class="size-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
									<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z" />
								</svg>
							</div>
							<div>
								<h3 class="font-semibold text-gray-800 dark:text-neutral-200">Courses Name</h3>
								<p class="text-gray-600 dark:text-neutral-400">{{ $coursesname }}</p>
							</div>
						</div>
					</div>

					<div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-neutral-600 dark:bg-neutral-700">
						<div class="flex items-center gap-3">
							<div class="flex-shrink-0">
								<svg class="size-8 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
									<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
								</svg>
							</div>
							<div>
								<h3 class="font-semibold text-gray-800 dark:text-neutral-200">Lecturer Name</h3>
								<p class="text-gray-600 dark:text-neutral-400">{{ $lecturername }}</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Evaluation -->
	{{--
		Submitting goes through a confirmation that names the lecturer and the
		course, because an evaluation cannot be changed or removed afterwards.
		Incomplete forms skip it and go straight to the server, which lists the
		unanswered questions. All checks still run on the server either way.
	--}}
	<div class="mx-auto max-w-7xl px-4 pb-10" x-data="{ submitting: false }">
		<form x-on:submit.prevent="Object.values($wire.scores).every(v => v !== null && v !== '') ? $refs.confirmSubmit.showModal() : $wire.submitEvaluation()">
			<div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-800">

				{{-- ============ DESKTOP TABLE (md and up) ============ --}}
				<div class="hidden overflow-x-auto md:block">
					<table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-700">
						<thead class="bg-gray-50 dark:bg-neutral-700">
							<tr>
								<th class="border-r border-gray-200 px-6 py-4 text-center text-sm font-semibold text-gray-900 dark:border-neutral-600 dark:text-neutral-200" style="width: 25%;">
									BAHAGIAN / PART
								</th>
								<th class="border-r border-gray-200 px-6 py-4 text-center text-sm font-semibold text-gray-900 dark:border-neutral-600 dark:text-neutral-200" style="width: 50%;">
									ASPEK PENILAIAN / EVALUATION ASPECT
								</th>
								<th class="px-6 py-4 text-center text-sm font-semibold text-gray-900 dark:text-neutral-200" style="width: 25%;">
									<div>SKALA/MARKAH || SCALE/MARK</div>
									<div class="mt-2 flex justify-center space-x-4">
										<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">1</span>
										<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">2</span>
										<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">3</span>
										<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">4</span>
										<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">5</span>
									</div>
								</th>
							</tr>
						</thead>
						<tbody class="divide-y divide-gray-200 bg-white dark:divide-neutral-700 dark:bg-neutral-800">
							@foreach ($sections as $sectionName => $questions)
								@if (count($questions) > 0)
									@foreach ($questions as $idx => $question)
										<tr wire:key="row-{{ $question["id"] }}-{{ $idx }}" class="{{ $idx === 0 ? "bg-gray-50 dark:bg-neutral-700/50" : "" }}">
											@if ($idx === 0)
												<td rowspan="{{ count($questions) }}" class="border-r border-gray-200 px-6 py-4 align-top text-sm font-medium text-gray-900 dark:border-neutral-600 dark:text-neutral-200">
													<div class="text-center">
														<div class="text-xs font-semibold leading-tight">{{ $sectionName }}</div>
													</div>
												</td>
											@endif
											<td class="{{ $idx > 0 ? "border-t border-gray-200 dark:border-neutral-600" : "" }} border-r border-gray-200 px-6 py-4 text-sm text-gray-900 dark:border-neutral-600 dark:text-neutral-200">
												{!! nl2br(e($question["text"])) !!}
											</td>
											<td class="{{ $idx > 0 ? "border-t border-gray-200 dark:border-neutral-600" : "" }} px-6 py-4">
												<div class="flex justify-center space-x-2">
													@for ($star = 1; $star <= 5; $star++)
														<label class="group cursor-pointer">
															<input type="radio" class="sr-only" name="scores_d[{{ $question["id"] }}]"
																wire:model.live="scores.{{ $question["id"] }}" value="{{ $star }}">
															<svg class="{{ ($scores[$question["id"]] ?? null) >= $star ? "text-yellow-400 dark:text-yellow-300 scale-110 drop-shadow-sm" : "text-gray-300 dark:text-neutral-600 hover:text-yellow-200 dark:hover:text-yellow-400 hover:scale-105" }} h-7 w-7 transform transition-all duration-200 group-hover:scale-110"
																xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
																<path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
															</svg>
														</label>
													@endfor
												</div>
											</td>
										</tr>
									@endforeach
								@endif
							@endforeach
						</tbody>
					</table>
				</div>

				{{-- ============ MOBILE CARDS (below md) ============ --}}
				<div class="md:hidden">
					@foreach ($sections as $sectionName => $questions)
						@if (count($questions) > 0)
							<!-- Section header -->
							<div class="border-b border-gray-200 bg-gray-100 px-4 py-2.5 dark:border-neutral-600 dark:bg-neutral-700">
								<h3 class="text-xs font-semibold uppercase tracking-wide text-gray-700 dark:text-neutral-300">{{ $sectionName }}</h3>
							</div>

							@foreach ($questions as $idx => $question)
								<div wire:key="card-{{ $question["id"] }}-{{ $idx }}" class="border-b border-gray-200 px-4 py-4 dark:border-neutral-700">
									<p class="mb-3 text-sm text-gray-900 dark:text-neutral-200">{!! nl2br(e($question["text"])) !!}</p>

									<!-- Big tappable stars with number labels -->
									<div class="flex items-center justify-between gap-1">
										@for ($star = 1; $star <= 5; $star++)
											<label class="group flex flex-1 cursor-pointer flex-col items-center gap-1 rounded-lg py-1 active:bg-yellow-50 dark:active:bg-yellow-900/20">
												<input type="radio" class="sr-only" name="scores_m[{{ $question["id"] }}]"
													wire:model.live="scores.{{ $question["id"] }}"  value="{{ $star }}">
												<svg class="{{ ($scores[$question["id"]] ?? null) >= $star ? "text-yellow-400 dark:text-yellow-300" : "text-gray-300 dark:text-neutral-600" }} h-9 w-9 transition-colors"
													xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
													<path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
												</svg>
												<span class="{{ ($scores[$question["id"]] ?? null) == $star ? "font-bold text-yellow-500 dark:text-yellow-400" : "text-gray-400 dark:text-neutral-500" }} text-xs">{{ $star }}</span>
											</label>
										@endfor
									</div>
								</div>
							@endforeach
						@endif
					@endforeach
				</div>

				<!-- Submit Section -->
				<div class="border-t border-gray-200 bg-gray-50 px-4 py-6 dark:border-neutral-700 dark:bg-neutral-700/30 sm:px-6">
					<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
						<div class="text-sm text-gray-600 dark:text-neutral-400">
							<p>Please ensure all questions are rated before submitting.</p>
							<p class="mt-1 text-xs">Your responses are anonymous and will help improve the course.</p>
						</div>

						<div class="flex gap-3">
							<button type="button" wire:click="resetForm"
								class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-neutral-600 dark:bg-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-600 sm:flex-none">
								Reset
							</button>

							<button type="submit"
								class="{{ collect($scores)->filter()->count() === 0 ? "opacity-50 cursor-not-allowed" : "" }} inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-neutral-800 sm:flex-none"
								{{ collect($scores)->filter()->count() === 0 ? "disabled" : "" }}>
								<svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
									<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
								</svg>
								Submit Evaluation
							</button>
						</div>
					</div>
				</div>
			</div>
		</form>

		{{-- wire:ignore.self: a re-render must not strip the "open" state the browser sets. --}}
		<dialog x-ref="confirmSubmit" wire:ignore.self aria-labelledby="confirm-submit-title"
			class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-black/50 dark:border-neutral-700 dark:bg-neutral-800">
			<div class="px-5 py-5 sm:px-6">
				<h3 id="confirm-submit-title" class="text-lg font-semibold text-gray-800 dark:text-neutral-200">
					Submit your evaluation?
				</h3>
				<p class="mt-1 text-sm text-gray-600 dark:text-neutral-400">You are evaluating:</p>

				<dl class="mt-3 space-y-2 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm dark:border-neutral-600 dark:bg-neutral-700/50">
					<div>
						<dt class="text-xs text-gray-500 dark:text-neutral-400">Lecturer</dt>
						<dd class="font-semibold text-gray-800 dark:text-neutral-100">{{ $lecturername }}</dd>
					</div>
					<div>
						<dt class="text-xs text-gray-500 dark:text-neutral-400">Course</dt>
						<dd class="font-medium text-gray-800 dark:text-neutral-200">{{ $coursescode }} — {{ $coursesname }}</dd>
					</div>
					<div>
						<dt class="text-xs text-gray-500 dark:text-neutral-400">Semester</dt>
						<dd class="text-gray-800 dark:text-neutral-200">Term {{ $currentAcademicSession->term ?? "" }}, {{ $currentAcademicSession->academic_year ?? "" }}</dd>
					</div>
				</dl>

				<p class="mt-3 text-sm text-gray-700 dark:text-neutral-300">
					Make sure this lecturer taught you in this course. <strong>You cannot change or delete an evaluation after you submit it.</strong>
				</p>

				@if ($currentAcademicSession?->student_selection)
					<p class="mt-2 text-xs text-gray-500 dark:text-neutral-400">
						Wrong lecturer? Don't submit —
						<a href="{{ route("student.chooselecturers", ["course_id" => $course_id]) }}" wire:navigate class="underline hover:text-gray-700 dark:hover:text-neutral-200">change your lecturers for this course</a>
						first.
					</p>
				@endif
			</div>

			<div class="flex flex-col-reverse gap-2 border-t border-gray-200 bg-gray-50 px-5 py-4 dark:border-neutral-700 dark:bg-neutral-700/30 sm:flex-row sm:justify-end sm:px-6">
				<button type="button" x-on:click="$refs.confirmSubmit.close()" x-bind:disabled="submitting"
					class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-neutral-600 dark:bg-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-600">
					Back to the form
				</button>
				<button type="button" x-bind:disabled="submitting"
					x-on:click="submitting = true; $wire.submitEvaluation().finally(() => { submitting = false; $refs.confirmSubmit.close() })"
					class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-60 dark:focus:ring-offset-neutral-800">
					<span x-show="! submitting">Yes, submit evaluation</span>
					<span x-show="submitting" x-cloak>Submitting…</span>
				</button>
			</div>
		</dialog>

		<!-- Progress Indicator -->
		<div class="mt-6 rounded-xl border border-gray-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
			<div class="flex items-center justify-between text-sm">
				<span class="text-gray-600 dark:text-neutral-400">Progress:</span>
				<span class="font-medium text-gray-800 dark:text-neutral-200">
					{{ collect($scores)->filter()->count() }} / {{ collect($scores)->count() }} done
					@if (collect($scores)->filter()->count() === collect($scores)->count() && collect($scores)->count() > 0)
						<span class="ml-2 text-green-600 dark:text-green-400">✓ Complete!</span>
					@endif
				</span>
			</div>
			<div class="mt-2 h-3 w-full rounded-full bg-gray-200 dark:bg-neutral-700">
				<div class="{{ collect($scores)->filter()->count() === collect($scores)->count() && collect($scores)->count() > 0 ? "from-green-500 to-green-600" : "" }} h-3 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 transition-all duration-500 ease-out"
					style="width: {{ collect($scores)->count() > 0 ? (collect($scores)->filter()->count() / collect($scores)->count()) * 100 : 0 }}%"></div>
			</div>
			@if (collect($scores)->count() > 0)
				<div class="mt-2 text-xs text-gray-500 dark:text-neutral-400">
					{{ round((collect($scores)->filter()->count() / collect($scores)->count()) * 100) }}% completed
				</div>
			@endif
		</div>
	</div>

	<!-- Success/Error Messages -->
	@if (session()->has("success"))
		<div class="mx-auto max-w-7xl px-4">
			<div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
				<div class="flex items-center gap-3">
					<svg class="size-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
					</svg>
					<p class="font-medium text-green-800 dark:text-green-200">{{ session("success") }}</p>
				</div>
			</div>
		</div>
	@endif

	@if (session()->has("error"))
		<div class="mx-auto max-w-7xl px-4">
			<div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-900/20">
				<div class="flex items-center gap-3">
					<svg class="size-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
					</svg>
					<p class="font-medium text-red-800 dark:text-red-200">{{ session("error") }}</p>
				</div>
			</div>
		</div>
	@endif
</div>
