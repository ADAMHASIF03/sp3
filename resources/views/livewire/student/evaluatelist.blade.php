<div>
	{{--
		Student → Courses to evaluate. (Flux free components only, no Flux Pro.)
		Desktop (md+): one row per course; the course's lecturers are stacked
		inside the Lecturer / Status / Actions cells. Every stacked line is a fixed
		h-9 and every flux:table.cell has the same padding, so a lecturer's name,
		status and button stay level across the three cells.
		Phone: one card per course. Both read $courses from EvaluateList.
	--}}
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<flux:card class="overflow-hidden p-0">

			<!-- Header -->
			<div class="grid gap-3 border-b border-zinc-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-white/10">
				<div>
					<flux:heading size="xl" level="2">Courses to Evaluate</flux:heading>
					<flux:text class="mt-1">
						Current Semester
						{{ $currentAcademicSession ? "(Term {$currentAcademicSession->term}, {$currentAcademicSession->academic_year})" : "— no current Academic Session" }}
					</flux:text>
				</div>

				@if ($courses->isNotEmpty())
					{{-- Counted per course, so choosing another lecturer never adds to the total. --}}
					<flux:badge color="zinc">{{ $doneCount }} of {{ $courses->count() }} {{ Str::plural('course', $courses->count()) }} done</flux:badge>
				@endif
			</div>

			@if ($currentAcademicSession && ! $evaluationOpen)
				{{-- py-4 (not pt-4): space below too, so the notice doesn't sit on the table's navy header. --}}
				<div class="px-6 py-4">
					<flux:callout color="amber" icon="exclamation-circle">
						<flux:callout.text>
							The evaluation period for this semester is not currently open.
							Please check back later, or contact your faculty office if you think this is a mistake.
						</flux:callout.text>
					</flux:callout>
				</div>
			@endif

			@if ($courses->isNotEmpty())

				<!-- ============ DESKTOP TABLE (md and up): one row per course ============ -->
				<div class="table-brand hidden md:block">
					<flux:table>
						<flux:table.columns>
							<flux:table.column>Course Code</flux:table.column>
							<flux:table.column>Course Name</flux:table.column>
							<flux:table.column>Lecturer</flux:table.column>
							<flux:table.column>Status</flux:table.column>
							<flux:table.column>Actions</flux:table.column>
						</flux:table.columns>

						<flux:table.rows>
							@foreach ($courses as $course)
								@php
									$chooseUrl = route('student.chooselecturers', ['course_id' => $course['course_id']]);
								@endphp
								<flux:table.row wire:key="row-{{ $course['course_id'] }}">

									<flux:table.cell variant="strong" class="align-top">
										<div class="flex min-h-9 items-center">{{ $course['code'] }}</div>
									</flux:table.cell>

									<flux:table.cell variant="strong" class="max-w-[28rem] whitespace-normal align-top">
										<div class="flex min-h-9 items-center">{{ $course['name'] }}</div>

										{{-- Course-level action: belongs to the course, not to any one lecturer. --}}
										@if ($course['can_change'])
											<flux:link :href="$chooseUrl" wire:navigate class="text-xs">Add or change lecturers</flux:link>
										@endif
									</flux:table.cell>

									@if ($course['total'] === 0)
										{{-- Nobody chosen / assigned yet: a single line. --}}
										<flux:table.cell class="align-top">
											<div class="flex h-9 items-center">
												{{ $course['state'] === 'choose' ? 'No lecturer chosen yet' : 'No lecturer assigned' }}
											</div>
										</flux:table.cell>

										<flux:table.cell class="align-top">
											<div class="flex h-9 items-center">
												@if ($course['state'] === 'waiting')
													<flux:badge size="sm" color="zinc">No lecturer assigned</flux:badge>
												@elseif ($evaluationOpen)
													<flux:badge size="sm" color="blue">Choose your lecturers</flux:badge>
												@else
													<flux:badge size="sm" color="zinc">Evaluation closed</flux:badge>
												@endif
											</div>
										</flux:table.cell>

										<flux:table.cell class="align-top">
											<div class="flex h-9 items-center">
												@if ($course['state'] === 'choose' && $evaluationOpen)
													<flux:button variant="primary" size="sm" :href="$chooseUrl" wire:navigate>Choose lecturers</flux:button>
												@elseif ($course['state'] === 'waiting')
													Not available yet
												@else
													Evaluation closed
												@endif
											</div>
										</flux:table.cell>
									@else
										{{-- One stacked line per lecturer, same height in all three cells. --}}
										<flux:table.cell variant="strong" class="align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													<li wire:key="row-{{ $course['course_id'] }}-name-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center font-normal">
														{{ $lecturer['name'] }}
													</li>
												@endforeach
											</ul>
										</flux:table.cell>

										<flux:table.cell class="align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													<li wire:key="row-{{ $course['course_id'] }}-status-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center">
														@if ($lecturer['evaluated'])
															<flux:badge size="sm" color="green">Completed</flux:badge>
														@elseif (! $evaluationOpen)
															<flux:badge size="sm" color="zinc">Evaluation closed</flux:badge>
														@else
															<flux:badge size="sm" color="amber">Pending</flux:badge>
														@endif
													</li>
												@endforeach
											</ul>
										</flux:table.cell>

										<flux:table.cell class="align-top">
											<ul class="flex flex-col gap-1">
												@foreach ($course['lecturers'] as $lecturer)
													@php
														$evaluateUrl = route('student.addevaluation', [
															'course_id'            => $course['course_id'],
															'academic_sessions_id' => $course['session_id'],
															'lecturer_id'          => $lecturer['lecturer_id'],
														]);
													@endphp
													<li wire:key="row-{{ $course['course_id'] }}-action-{{ $lecturer['lecturer_id'] }}"
														class="flex h-9 items-center">
														@if ($lecturer['evaluated'])
															Thank you
														@elseif (! $evaluationOpen)
															Evaluation closed
														@else
															<flux:button variant="primary" size="sm" icon="pencil-square"
																:href="$evaluateUrl" wire:navigate
																aria-label="Evaluate {{ $lecturer['name'] }}">Evaluate</flux:button>
														@endif
													</li>
												@endforeach
											</ul>
										</flux:table.cell>
									@endif
								</flux:table.row>
							@endforeach
						</flux:table.rows>
					</flux:table>
				</div>

				<!-- Footer (desktop) -->
				<div class="hidden border-t border-zinc-200 px-6 py-4 md:block dark:border-white/10">
					<flux:text>
						Showing
						<span class="ml-1 font-semibold text-zinc-800 dark:text-white">{{ $courses->count() }}</span>
						<span class="ml-1">{{ Str::plural('course', $courses->count()) }}</span>
					</flux:text>
				</div>

			@else
				<!-- Empty State -->
				<div class="p-8 text-center">
					<flux:icon.book-open class="mx-auto mb-4 size-12 text-zinc-300 dark:text-zinc-600" />
					<flux:heading size="lg">No courses to evaluate</flux:heading>
					<flux:text class="mx-auto mt-1 max-w-md">
						You have no course enrolments for the current academic session. Contact the administrator if this seems incorrect.
					</flux:text>
				</div>
			@endif
		</flux:card>

		<!-- ============ PHONE: one card per course (below md) ============ -->
		@if ($courses->isNotEmpty())
			<div class="md:hidden">
				@foreach ($courses as $course)
					@php
						$chooseUrl = route('student.chooselecturers', ['course_id' => $course['course_id']]);
					@endphp
					<flux:card wire:key="card-course-{{ $course['course_id'] }}" class="mt-4"
						role="region" aria-labelledby="card-course-{{ $course['course_id'] }}-name">

						<div class="flex items-start justify-between gap-3">
							<div class="min-w-0">
								<flux:text size="sm" class="font-semibold uppercase tracking-[0.04em]">{{ $course['code'] }}</flux:text>
								<flux:heading size="lg" level="3" id="card-course-{{ $course['course_id'] }}-name">{{ $course['name'] }}</flux:heading>
							</div>

							<div class="shrink-0">
								@switch ($course['state'])
									@case ('choose')
										@if ($evaluationOpen)
											<flux:badge size="sm" color="amber">To choose</flux:badge>
										@else
											<flux:badge size="sm" color="zinc">Closed</flux:badge>
										@endif
										@break
									@case ('waiting')
										<flux:badge size="sm" color="amber">No lecturer yet</flux:badge>
										@break
									@case ('todo')
										@if ($evaluationOpen)
											<flux:badge size="sm" color="zinc">{{ $course['done'] }} of {{ $course['total'] }} evaluated</flux:badge>
										@else
											<flux:badge size="sm" color="zinc">Closed</flux:badge>
										@endif
										@break
									@default
										<flux:badge size="sm" color="green">Completed</flux:badge>
								@endswitch
							</div>
						</div>

						@if ($course['state'] === 'choose')
							@if ($evaluationOpen)
								<div class="mt-3 flex flex-col gap-3">
									<flux:text>Who taught you this course?</flux:text>
									<flux:button variant="primary" class="w-full" :href="$chooseUrl" wire:navigate>Choose lecturers</flux:button>
								</div>
							@else
								<flux:text class="mt-3">The evaluation period is not currently open.</flux:text>
							@endif

						@elseif ($course['state'] === 'waiting')
							<flux:text class="mt-3">
								No lecturer has been assigned to this course yet. Check back later, or contact the administrator if this seems wrong.
							</flux:text>

						@else
							<ul class="mt-3 divide-y divide-zinc-200 dark:divide-white/10">
								@foreach ($course['lecturers'] as $lecturer)
									@php
										$evaluateUrl = route('student.addevaluation', [
											'course_id'            => $course['course_id'],
											'academic_sessions_id' => $course['session_id'],
											'lecturer_id'          => $lecturer['lecturer_id'],
										]);
									@endphp
									<li wire:key="card-course-{{ $course['course_id'] }}-lecturer-{{ $lecturer['lecturer_id'] }}"
										class="flex items-center justify-between gap-3 py-2.5">
										<flux:text variant="strong" class="min-w-0 break-words">{{ $lecturer['name'] }}</flux:text>

										<span class="shrink-0">
											@if ($lecturer['evaluated'])
												<flux:text color="green" inline class="inline-flex items-center gap-1">
													<flux:icon.check variant="micro" />
													Evaluated
												</flux:text>
											@elseif ($evaluationOpen)
												<flux:button variant="primary" size="sm" :href="$evaluateUrl" wire:navigate
													aria-label="Evaluate {{ $lecturer['name'] }}">Evaluate</flux:button>
											@else
												<flux:text inline>Closed</flux:text>
											@endif
										</span>
									</li>
								@endforeach
							</ul>

							{{-- Course-level action: belongs to the course, not to any one lecturer. --}}
							@if ($course['can_change'])
								<div class="mt-2 border-t border-zinc-200 pt-3 dark:border-white/10">
									<flux:button class="w-full" :href="$chooseUrl" wire:navigate>Add or change lecturers</flux:button>
								</div>
							@endif
						@endif
					</flux:card>
				@endforeach
			</div>
		@endif
	</div>
</div>
