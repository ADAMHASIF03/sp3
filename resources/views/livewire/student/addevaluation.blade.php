<div>
	{{-- Student → evaluate one lecturer for one course. Flux free components only (no Flux Pro). --}}

	<!-- Course Info Header -->
	<div class="mx-auto max-w-7xl px-4 py-6">
		<flux:card>
			<div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
				<div>
					<flux:heading size="xl" level="2">Evaluate Courses</flux:heading>
					<flux:text class="mt-1">Please rate each aspect of the course and teaching</flux:text>
				</div>
				<div class="flex flex-col gap-2 text-sm sm:flex-row">
					<div class="rounded-lg bg-zinc-50 px-3 py-2 dark:bg-white/5">
						<span class="font-medium text-zinc-800 dark:text-white">Course ID:</span>
						<span class="text-zinc-500 dark:text-zinc-300">{{ $coursescode }}</span>
					</div>
					<div class="rounded-lg bg-zinc-50 px-3 py-2 dark:bg-white/5">
						<span class="font-medium text-zinc-800 dark:text-white">Current Semester:</span>
						<span class="text-zinc-500 dark:text-zinc-300">
							Term {{ $currentAcademicSession->term ?? "" }} Year {{ $currentAcademicSession->academic_year ?? "" }}
						</span>
					</div>
				</div>
			</div>

			<!-- Course Details -->
			<div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
				<div class="flex items-center gap-3 rounded-lg bg-zinc-50 p-4 dark:bg-white/5">
					<flux:icon.book-open class="size-7 shrink-0 text-[var(--color-accent-content)]" />
					<div class="min-w-0">
						<flux:heading>Courses Name</flux:heading>
						<flux:text class="break-words">{{ $coursesname }}</flux:text>
					</div>
				</div>

				<div class="flex items-center gap-3 rounded-lg bg-zinc-50 p-4 dark:bg-white/5">
					<flux:icon.user class="size-7 shrink-0 text-[var(--color-accent-content)]" />
					<div class="min-w-0">
						<flux:heading>Lecturer Name</flux:heading>
						<flux:text class="break-words">{{ $lecturername }}</flux:text>
					</div>
				</div>
			</div>
		</flux:card>
	</div>

	<!-- Evaluation -->
	{{--
		Submitting goes through a confirmation that names the lecturer and the
		course, because an evaluation cannot be changed or removed afterwards.
		Incomplete forms skip it and go straight to the server, which lists the
		unanswered questions. All checks still run on the server either way.
		The confirmation stays a native <dialog> (same open/close logic as before);
		only its contents use Flux.
	--}}
	<div class="mx-auto max-w-7xl px-4 pb-10"
		x-data="{
			submitting: false,
			confirmSubmit() {
				this.submitting = true;
				this.$wire.submitEvaluation().finally(() => { this.submitting = false; this.$refs.confirmSubmit.close(); });
			},
		}">
		<form x-on:submit.prevent="Object.values($wire.scores).every(v => v !== null && v !== '') ? $refs.confirmSubmit.showModal() : $wire.submitEvaluation()">
			<flux:card class="overflow-hidden p-0">

				{{--
					DESKTOP TABLE (md and up). A plain <table>, not flux:table: the section
					column uses rowspan, and flux:table.cell strips the left padding from
					every row's first cell, which would mis-align the rowspan rows.
				--}}
				<div class="hidden overflow-x-auto md:block">
					<table class="min-w-full text-sm">
						<thead class="bg-zinc-50 dark:bg-white/5">
							<tr>
								<th class="border-b border-r border-zinc-200 px-6 py-4 text-center font-medium text-zinc-800 dark:border-white/10 dark:text-white" style="width: 25%;">
									BAHAGIAN / PART
								</th>
								<th class="border-b border-r border-zinc-200 px-6 py-4 text-center font-medium text-zinc-800 dark:border-white/10 dark:text-white" style="width: 50%;">
									ASPEK PENILAIAN / EVALUATION ASPECT
								</th>
								<th class="border-b border-zinc-200 px-6 py-4 text-center font-medium text-zinc-800 dark:border-white/10 dark:text-white" style="width: 25%;">
									<div>SKALA/MARKAH || SCALE/MARK</div>
									<div class="mt-2 flex justify-center space-x-4 text-zinc-500 dark:text-zinc-400">
										@for ($n = 1; $n <= 5; $n++)
											<span class="flex h-8 w-8 items-center justify-center text-xs font-medium">{{ $n }}</span>
										@endfor
									</div>
								</th>
							</tr>
						</thead>
						<tbody>
							@foreach ($sections as $sectionName => $questions)
								@if (count($questions) > 0)
									@foreach ($questions as $idx => $question)
										<tr wire:key="row-{{ $question["id"] }}-{{ $idx }}">
											@if ($idx === 0)
												<td rowspan="{{ count($questions) }}" class="border-b border-r border-zinc-200 bg-zinc-50 px-6 py-4 align-top dark:border-white/10 dark:bg-white/5">
													<div class="text-center text-xs font-semibold leading-tight text-zinc-800 dark:text-white">{{ $sectionName }}</div>
												</td>
											@endif
											<td class="border-b border-r border-zinc-200 px-6 py-4 text-zinc-800 dark:border-white/10 dark:text-zinc-200">
												{!! nl2br(e($question["text"])) !!}
											</td>
											<td class="border-b border-zinc-200 px-6 py-4 dark:border-white/10">
												<div class="flex justify-center space-x-2">
													@for ($star = 1; $star <= 5; $star++)
														<label class="group cursor-pointer">
															{{-- wire:model.live: the stars and the progress bar must update on each tap. --}}
															<input type="radio" class="sr-only" name="scores_d[{{ $question["id"] }}]"
																wire:model.live="scores.{{ $question["id"] }}" value="{{ $star }}">
															<svg class="{{ ($scores[$question["id"]] ?? null) >= $star ? "text-yellow-400 dark:text-yellow-300 scale-110 drop-shadow-sm" : "text-zinc-300 dark:text-zinc-600 hover:text-yellow-200 dark:hover:text-yellow-400 hover:scale-105" }} h-7 w-7 transform transition-all duration-200 group-hover:scale-110"
																xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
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
							<div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2.5 dark:border-white/10 dark:bg-white/5">
								<flux:heading level="3" class="text-xs uppercase tracking-wide">{{ $sectionName }}</flux:heading>
							</div>

							@foreach ($questions as $idx => $question)
								<div wire:key="card-{{ $question["id"] }}-{{ $idx }}" class="border-b border-zinc-200 px-4 py-4 dark:border-white/10">
									<p class="mb-3 text-sm text-zinc-800 dark:text-zinc-200">{!! nl2br(e($question["text"])) !!}</p>

									<!-- Big tappable stars with number labels -->
									<div class="flex items-center justify-between gap-1">
										@for ($star = 1; $star <= 5; $star++)
											<label class="group flex flex-1 cursor-pointer flex-col items-center gap-1 rounded-lg py-1 active:bg-yellow-50 dark:active:bg-yellow-900/20">
												{{-- wire:model.live: the stars and the progress bar must update on each tap. --}}
												<input type="radio" class="sr-only" name="scores_m[{{ $question["id"] }}]"
													wire:model.live="scores.{{ $question["id"] }}" value="{{ $star }}">
												<svg class="{{ ($scores[$question["id"]] ?? null) >= $star ? "text-yellow-400 dark:text-yellow-300" : "text-zinc-300 dark:text-zinc-600" }} h-9 w-9 transition-colors"
													xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
													<path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z" />
												</svg>
												<span class="{{ ($scores[$question["id"]] ?? null) == $star ? "font-bold text-yellow-500 dark:text-yellow-400" : "text-zinc-400 dark:text-zinc-500" }} text-xs">{{ $star }}</span>
											</label>
										@endfor
									</div>
								</div>
							@endforeach
						@endif
					@endforeach
				</div>

				<!-- Submit Section -->
				<div class="bg-zinc-50 px-4 py-6 sm:px-6 dark:bg-white/5">
					<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
						<div>
							<flux:text>Please ensure all questions are rated before submitting.</flux:text>
							<flux:text size="sm" class="mt-1">Your responses are anonymous and will help improve the course.</flux:text>
						</div>

						<div class="flex gap-3">
							<flux:button wire:click="resetForm" class="flex-1 sm:flex-none">Reset</flux:button>

							<flux:button type="submit" variant="primary" icon="check" :loading="false"
								class="flex-1 sm:flex-none"
								:disabled="collect($scores)->filter()->count() === 0">
								Submit Evaluation
							</flux:button>
						</div>
					</div>
				</div>
			</flux:card>
		</form>

		{{-- wire:ignore.self: a re-render must not strip the "open" state the browser sets. --}}
		<dialog x-ref="confirmSubmit" wire:ignore.self aria-labelledby="confirm-submit-title"
			class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-zinc-200 bg-white p-0 text-left shadow-xl backdrop:bg-black/50 dark:border-white/10 dark:bg-zinc-800">
			<div class="px-5 py-5 sm:px-6">
				<flux:heading size="lg" level="3" id="confirm-submit-title">Submit your evaluation?</flux:heading>
				<flux:text class="mt-1">You are evaluating:</flux:text>

				<dl class="mt-3 space-y-2 rounded-lg bg-zinc-50 p-3 text-sm dark:bg-white/5">
					<div>
						<dt class="text-xs text-zinc-500 dark:text-zinc-400">Lecturer</dt>
						<dd class="font-semibold text-zinc-800 dark:text-white">{{ $lecturername }}</dd>
					</div>
					<div>
						<dt class="text-xs text-zinc-500 dark:text-zinc-400">Course</dt>
						<dd class="font-medium text-zinc-800 dark:text-zinc-200">{{ $coursescode }} — {{ $coursesname }}</dd>
					</div>
					<div>
						<dt class="text-xs text-zinc-500 dark:text-zinc-400">Semester</dt>
						<dd class="text-zinc-800 dark:text-zinc-200">Term {{ $currentAcademicSession->term ?? "" }}, {{ $currentAcademicSession->academic_year ?? "" }}</dd>
					</div>
				</dl>

				<flux:text variant="strong" class="mt-3">
					Make sure this lecturer taught you in this course. <strong>You cannot change or delete an evaluation after you submit it.</strong>
				</flux:text>

				@if ($currentAcademicSession?->student_selection)
					<flux:text size="sm" class="mt-2">
						Wrong lecturer? Don't submit —
						<flux:link :href="route('student.chooselecturers', ['course_id' => $course_id])" wire:navigate>change your lecturers for this course</flux:link>
						first.
					</flux:text>
				@endif
			</div>

			<div class="flex flex-col-reverse gap-2 border-t border-zinc-200 bg-zinc-50 px-5 py-4 sm:flex-row sm:justify-end sm:px-6 dark:border-white/10 dark:bg-white/5">
				<flux:button x-on:click="$refs.confirmSubmit.close()" x-bind:disabled="submitting">Back to the form</flux:button>
				<flux:button variant="primary" x-on:click="confirmSubmit()" x-bind:disabled="submitting">
					<span x-show="! submitting">Yes, submit evaluation</span>
					<span x-show="submitting" x-cloak>Submitting…</span>
				</flux:button>
			</div>
		</dialog>

		<!-- Progress Indicator -->
		@php
			$answered = collect($scores)->filter()->count();
			$total    = collect($scores)->count();
			$complete = $total > 0 && $answered === $total;
		@endphp
		<flux:card size="sm" class="mt-6">
			<div class="flex items-center justify-between text-sm">
				<flux:text>Progress:</flux:text>
				<span class="font-medium text-zinc-800 dark:text-white">
					{{ $answered }} / {{ $total }} done
					@if ($complete)
						<span class="ml-2 text-green-600 dark:text-green-400">✓ Complete!</span>
					@endif
				</span>
			</div>
			{{-- A plain bar, not flux:progress: flux:progress only reads its value on
			     page load, and this one must move on every star tap. Styled to match. --}}
			<div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-zinc-200 dark:bg-white/10" role="progressbar"
				aria-label="Questions answered" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $answered }}">
				<div class="h-full rounded-full transition-[width] duration-300 ease-out {{ $complete ? 'bg-green-600 dark:bg-green-400' : 'bg-[var(--color-accent)]' }}"
					style="width: {{ $total > 0 ? ($answered / $total) * 100 : 0 }}%"></div>
			</div>
			@if ($total > 0)
				<flux:text size="sm" class="mt-2">{{ round(($answered / $total) * 100) }}% completed</flux:text>
			@endif
		</flux:card>
	</div>

	<!-- Success/Error Messages -->
	@if (session()->has("success"))
		<div class="mx-auto max-w-7xl px-4">
			<flux:callout color="green" icon="check-circle" :heading="session('success')" />
		</div>
	@endif

	@if (session()->has("error"))
		<div class="mx-auto max-w-7xl px-4">
			<flux:callout color="red" icon="x-circle" :heading="session('error')" />
		</div>
	@endif
</div>
