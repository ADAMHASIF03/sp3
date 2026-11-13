<div>
	{{--
		Student → Courses to evaluate.
		Desktop (md+): the original table with status badges, ONE ROW PER COURSE — the course's
		lecturers are stacked inside the Lecturer / Status / Actions cells. Every
		stacked line is a fixed h-9, so a lecturer's name, status and button stay
		level across the three cells (names don't wrap; the table scrolls instead).
		Phone: one card per course. Both read $courses from EvaluateList.
	--}}
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<div class="skydash-card overflow-hidden">

			<!-- Header -->
			<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<div>
					<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Courses to Evaluate</h2>
					<p class="text-sm text-gray-600 dark:text-neutral-400">
						Current Semester
						{{ $currentAcademicSession ? "(Term {$currentAcademicSession->term}, {$currentAcademicSession->academic_year})" : "— no current Academic Session" }}
					</p>
				</div>

				@if ($courses->isNotEmpty())
					{{-- Counted per course, so choosing another lecturer never adds to the total. --}}
					<span class="text-sm text-gray-800 dark:text-neutral-200">{{ $doneCount }} of {{ $courses->count() }} {{ Str::plural('course', $courses->count()) }} done</span>
				@endif
			</div>

			@if ($currentAcademicSession && ! $evaluationOpen)
				<div class="border-b bg-amber-50 px-6 py-3 dark:bg-amber-900/20" style="border-color: var(--skydash-row-border);">
					<div class="flex items-start gap-x-2">
						<svg class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
							<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
						</svg>
						<p class="text-sm text-amber-800 dark:text-amber-200">
							The evaluation period for this semester is not currently open.
							Please check back later, or contact your faculty office if you think this is a mistake.
						</p>
					</div>
				</div>
			@endif

			@if ($courses->isNotEmpty())

				<!-- ============ DESKTOP TABLE (md and up): one row per course ============ -->
				<div class="hidden overflow-x-auto md:block">
					<table class="skydash-table">
						<thead class="skydash-thead">
							<tr>
								<th scope="col" class="text-left">Course Code</th>
								<th scope="col" class="text-left">Course Name</th>
								<th scope="col" class="text-left">Lecturer</th>
								<th scope="col" class="text-left">Status</th>
								<th scope="col" class="text-left">Actions</th>
							</tr>
						</thead>

						<tbody class="skydash-tbody">
							@foreach ($courses as $course)
								<tr wire:key="row-{{ $course['course_id'] }}">

									<td class="h-px w-auto whitespace-nowrap align-top">
										<div class="flex min-h-9 items-center">
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $course['code'] }}</span>
										</div>
									</td>

									<td class="skydash-td--wrap h-px max-w-[28rem] align-top">
										<div class="flex min-h-9 items-center">
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $course['name'] }}</span>
										</div>

										{{-- Course-level action: belongs to the course, not to any one lecturer. --}}
										@if ($course['can_change'])
											<a href="{{ route('student.chooselecturers', ['course_id' => $course['course_id']]) }}" wire:navigate
											   class="text-xs font-medium underline underline-offset-2"
											   style="color: var(--skydash-primary-600);">Add or change lecturers</a>
										@endif
									</td>

									@if ($course['total'] === 0)
										{{-- Nobody chosen / assigned yet: a single line. --}}
										<td class="h-px whitespace-nowrap align-top">
											<div class="flex h-9 items-center text-sm text-gray-500 dark:text-neutral-400">
												{{ $course['state'] === 'choose' ? 'No lecturer chosen yet' : 'No lecturer assigned' }}
											</div>
										</td>

										<td class="h-px w-auto whitespace-nowrap align-top">
											<div class="flex h-9 items-center">
												@if ($course['state'] === 'waiting')
													<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-gray-100 text-gray-700 ring-gray-500/20 dark:bg-neutral-800 dark:text-neutral-300">No lecturer assigned</span>
												@elseif ($evaluationOpen)
													<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-blue-100 text-blue-800 ring-blue-600/20 dark:bg-blue-900/30 dark:text-blue-200">Choose your lecturers</span>
												@else
													<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-gray-100 text-gray-700 ring-gray-500/20 dark:bg-neutral-800 dark:text-neutral-300">Evaluation closed</span>
												@endif
											</div>
										</td>

										<td class="h-px w-auto whitespace-nowrap align-top">
											<div class="flex h-9 items-center">
												@if ($course['state'] === 'choose' && $evaluationOpen)
													<a href="{{ route('student.chooselecturers', ['course_id' => $course['course_id']]) }}" wire:navigate
													   class="inline-flex items-center gap-x-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
														Choose lecturers
													</a>
												@elseif ($course['state'] === 'waiting')
													<span class="text-sm text-gray-500 dark:text-neutral-400">Not available yet</span>
												@else
													<span class="text-sm text-gray-500 dark:text-neutral-400">Evaluation closed</span>
												@endif
											</div>
										</td>
									@else
										{{-- One stacked line per lecturer, same height in all three cells. --}}
										<td class="h-px whitespace-nowrap align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													<li wire:key="row-{{ $course['course_id'] }}-name-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center text-sm text-gray-800 dark:text-neutral-200">
														{{ $lecturer['name'] }}
													</li>
												@endforeach
											</ul>
										</td>

										<td class="h-px w-auto whitespace-nowrap align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													<li wire:key="row-{{ $course['course_id'] }}-status-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center">
														@if ($lecturer['evaluated'])
															<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-emerald-100 text-emerald-800 ring-emerald-600/20 dark:bg-emerald-900/30 dark:text-emerald-300">Completed</span>
														@elseif (! $evaluationOpen)
															<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-gray-100 text-gray-700 ring-gray-500/20 dark:bg-neutral-800 dark:text-neutral-300">Evaluation closed</span>
														@else
															<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-amber-100 text-amber-800 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-200">Pending</span>
														@endif
													</li>
												@endforeach
											</ul>
										</td>

										<td class="h-px w-auto whitespace-nowrap align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													<li wire:key="row-{{ $course['course_id'] }}-action-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center">
														@if ($lecturer['evaluated'])
															<span class="text-sm text-gray-500 dark:text-neutral-400">Thank you</span>
														@elseif (! $evaluationOpen)
															<span class="text-sm text-gray-500 dark:text-neutral-400">Evaluation closed</span>
														@else
															<a href="{{ route('student.addevaluation', [
																	'course_id'            => $course['course_id'],
																	'academic_sessions_id' => $course['session_id'],
																	'lecturer_id'          => $lecturer['lecturer_id'],
																]) }}" wire:navigate
															   aria-label="Evaluate {{ $lecturer['name'] }}"
															   class="inline-flex items-center gap-x-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
																<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
																	 stroke="currentColor" class="size-4" aria-hidden="true">
																	<path stroke-linecap="round" stroke-linejoin="round"
																		  d="M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
																</svg>
																Evaluate
															</a>
														@endif
													</li>
												@endforeach
											</ul>
										</td>
									@endif
								</tr>
							@endforeach
						</tbody>
					</table>
				</div>

				<!-- Footer (desktop) -->
				<div class="hidden gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
					style="border-color: var(--skydash-row-border);">
					<p class="text-sm text-gray-600 dark:text-neutral-400">
						Showing
						<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $courses->count() }}</span>
						<span class="ml-1">{{ Str::plural('course', $courses->count()) }}</span>
					</p>
				</div>

			@else
				<!-- Empty State -->
				<div class="p-8 text-center">
					<svg class="mx-auto mb-4 size-12 text-line" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
						<path stroke-linecap="round" stroke-linejoin="round"
							d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z"/>
					</svg>
					<p class="text-[15px] font-semibold text-ink dark:text-white">No courses to evaluate</p>
					<p class="mx-auto mt-1 max-w-md text-[13.5px] text-muted">
						You have no course enrolments for the current academic session. Contact the administrator if this seems incorrect.
					</p>
				</div>
			@endif
		</div>

		<!-- ============ PHONE: one card per course (below md) ============ -->
		@if ($courses->isNotEmpty())
			<div class="md:hidden">
				@foreach ($courses as $course)
					<section wire:key="card-course-{{ $course['course_id'] }}" class="skydash-card mt-4"
							 aria-labelledby="card-course-{{ $course['course_id'] }}-name">

						<div class="flex items-start justify-between gap-3">
							<div class="min-w-0">
								<p class="text-xs font-semibold uppercase tracking-[0.04em] text-gray-500 dark:text-neutral-400">{{ $course['code'] }}</p>
								<h3 id="card-course-{{ $course['course_id'] }}-name" class="text-[15px] font-semibold text-gray-800 dark:text-neutral-200">
									{{ $course['name'] }}
								</h3>
							</div>

							<div class="shrink-0">
								@switch ($course['state'])
									@case ('choose')
										@if ($evaluationOpen)
											<span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/20 dark:text-amber-200">To choose</span>
										@else
											<span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-500/10 dark:bg-neutral-800 dark:text-neutral-300">Closed</span>
										@endif
										@break
									@case ('waiting')
										<span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/20 dark:text-amber-200">No lecturer yet</span>
										@break
									@case ('todo')
										@if ($evaluationOpen)
											<span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-500/10 dark:bg-neutral-800 dark:text-neutral-300">{{ $course['done'] }} of {{ $course['total'] }} evaluated</span>
										@else
											<span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-500/10 dark:bg-neutral-800 dark:text-neutral-300">Closed</span>
										@endif
										@break
									@default
										<span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-900/20 dark:text-emerald-300">Completed</span>
								@endswitch
							</div>
						</div>

						@if ($course['state'] === 'choose')
							@if ($evaluationOpen)
								<div class="mt-3 flex flex-col gap-3">
									<p class="text-sm text-gray-600 dark:text-neutral-400">Who taught you this course?</p>
									<a href="{{ route('student.chooselecturers', ['course_id' => $course['course_id']]) }}" wire:navigate
									   class="skydash-btn skydash-btn-primary w-full">
										Choose lecturers
									</a>
								</div>
							@else
								<p class="mt-3 text-sm text-gray-500 dark:text-neutral-400">The evaluation period is not currently open.</p>
							@endif

						@elseif ($course['state'] === 'waiting')
							<p class="mt-3 text-sm text-gray-500 dark:text-neutral-400">
								No lecturer has been assigned to this course yet. Check back later, or contact the administrator if this seems wrong.
							</p>

						@else
							<ul class="mt-3 divide-y" style="border-color: var(--skydash-row-border);">
								@foreach ($course['lecturers'] as $lecturer)
									<li wire:key="card-course-{{ $course['course_id'] }}-lecturer-{{ $lecturer['lecturer_id'] }}"
										class="flex items-center justify-between gap-3 py-2.5" style="border-color: var(--skydash-row-border);">
										<span class="min-w-0 break-words text-sm text-gray-800 dark:text-neutral-200">{{ $lecturer['name'] }}</span>

										<span class="shrink-0">
											@if ($lecturer['evaluated'])
												<span class="inline-flex items-center gap-1 text-sm text-emerald-700 dark:text-emerald-400">
													<svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
														<path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
													</svg>
													Evaluated
												</span>
											@elseif ($evaluationOpen)
												<a href="{{ route('student.addevaluation', [
														'course_id'            => $course['course_id'],
														'academic_sessions_id' => $course['session_id'],
														'lecturer_id'          => $lecturer['lecturer_id'],
													]) }}" wire:navigate
												   class="skydash-btn skydash-btn-primary"
												   aria-label="Evaluate {{ $lecturer['name'] }}">Evaluate</a>
											@else
												<span class="text-sm text-gray-500 dark:text-neutral-400">Closed</span>
											@endif
										</span>
									</li>
								@endforeach
							</ul>

							{{-- Course-level action: belongs to the course, not to any one lecturer. --}}
							@if ($course['can_change'])
								<div class="mt-2 border-t pt-3" style="border-color: var(--skydash-row-border);">
									<a href="{{ route('student.chooselecturers', ['course_id' => $course['course_id']]) }}" wire:navigate
									   class="skydash-btn skydash-btn-secondary w-full">Add or change lecturers</a>
								</div>
							@endif
						@endif
					</section>
				@endforeach
			</div>
		@endif
	</div>
</div>
