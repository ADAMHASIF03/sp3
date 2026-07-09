<div>
	<!-- Table Section -->
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<div class="flex flex-col">
			<div class="w-full">
				<div class="w-full">
					<div class="skydash-card overflow-hidden">

						<!-- Header (title + Add button) -->
						<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<div>
								<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">My Teaching Assignments</h2>
								<p class="text-sm text-gray-600 dark:text-neutral-400">
									Current Semester
									{{ $currentSemester ? "(Term {$currentSemester->term}, {$currentSemester->academic_year})" : "— no current semester" }}
								</p>

								@if ($lecturer)
									<p class="mt-1 text-xs text-gray-500 dark:text-neutral-500">
										Lecturer: {{ $lecturer->user?->name ?? "Unknown" }}
										@if ($lecturer->staff_number)
											({{ $lecturer->staff_number }})
										@endif
									</p>
								@endif
							</div>

							<!-- Add Subject & Students button (full flow, no params) -->
							<div class="inline-flex gap-x-2">
								<a class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90"
									href="{{ route('lecturer.add-student') }}" wire:navigate>
									<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path d="M5 12h14" />
										<path d="M12 5v14" />
									</svg>
									Add Subject &amp; Students
								</a>
							</div>
						</div>

						<!-- Filter bar -->
						<div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-3">
								<div class="w-full md:w-40">
									<select wire:model.live="statusFilter" class="skydash-select text-sm">
										<option value="">All Semesters</option>
										<option value="Y">Active</option>
										<option value="N">Inactive</option>
									</select>
								</div>
							</div>
						</div>

						@if ($teachingAssignments && $teachingAssignments->count() > 0)

							<!-- ============ DESKTOP TABLE (md and up) ============ -->
							<div class="hidden overflow-x-auto md:block">
								<table class="skydash-table">
									<thead class="skydash-thead">
										<tr>
											<th scope="col" class="text-left">Semester</th>
											<th scope="col" class="text-left">Academic Year</th>
											<th scope="col" class="text-left">Subject Code</th>
											<th scope="col" class="text-left">Subject Name</th>
											<th scope="col" class="text-left">Students Enrolled</th>
											<th scope="col" class="text-mid">Actions</th>
										</tr>
									</thead>

									<tbody class="skydash-tbody">
										@foreach ($teachingAssignments as $assignment)
											<tr wire:key="row-{{ $assignment->id }}">
												<td class="h-px w-auto whitespace-nowrap">
													Semester {{ $assignment->semester->term ?? 'N/A' }} - {{ $assignment->semester->academic_year ?? 'N/A' }}
													<div class="text-xs text-gray-500">
														@if ($assignment->semester)
															{{ \Carbon\Carbon::parse($assignment->semester->start_date)->format('M d, Y') }} -
															{{ \Carbon\Carbon::parse($assignment->semester->end_date)->format('M d, Y') }}
														@endif
													</div>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													@if ($assignment->semester?->status === 'Y')
														<span class="inline-flex items-center gap-x-1.5 rounded-full bg-green-100 px-3 py-1.5 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">
															<span class="inline-block size-1.5 rounded-full bg-green-800 dark:bg-green-500"></span>
															Active
														</span>
													@else
														<span class="inline-flex items-center gap-x-1.5 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 dark:bg-gray-800/30 dark:text-gray-500">
															<span class="inline-block size-1.5 rounded-full bg-gray-800 dark:bg-gray-500"></span>
															Inactive
														</span>
													@endif
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->subject?->subject_code ?? "N/A" }}</span>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->subject?->subject_name ?? "N/A" }}</span>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->enrollments_count ?? 0 }} &nbsp; students</span>
												</td>

												<!-- Actions: Preline dropdown -->
												<td class="size-px whitespace-nowrap">
													<div class="px-6 py-1.5">
														<div class="hs-dropdown [--placement:bottom-right] [--strategy:fixed] relative inline-block">
															<button id="hs-dropdown-{{ $assignment->id }}" type="button"
																class="hs-dropdown-toggle inline-flex items-center justify-center gap-2 rounded-lg px-2 py-1.5 align-middle text-sm text-gray-600 hover:bg-gray-100 focus:outline-hidden dark:text-neutral-400 dark:hover:bg-neutral-700"
																aria-haspopup="menu" aria-expanded="false" aria-label="Actions">
																<svg class="size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
																	<circle cx="12" cy="12" r="1" /><circle cx="19" cy="12" r="1" /><circle cx="5" cy="12" r="1" />
																</svg>
															</button>

															<div class="hs-dropdown-menu duration transition-[opacity,margin] hs-dropdown-open:opacity-100 z-20 hidden min-w-44 rounded-lg bg-white p-1 opacity-0 shadow-2xl border border-gray-300 dark:bg-neutral-800 dark:border dark:border-neutral-700"
																role="menu" aria-orientation="vertical" aria-labelledby="hs-dropdown-{{ $assignment->id }}">
																<a class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm text-gray-800 hover:bg-gray-300 focus:outline-hidden dark:text-neutral-300 dark:hover:bg-neutral-700"
																	href="{{ route('lecturer.subjectscore', ['subject_id' => $assignment->subject_id, 'semester_id' => $assignment->semester_id]) }}" wire:navigate>
																	<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
																		<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z" />
																		<path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z" />
																	</svg>
																	View Results
																</a>
																<a class="flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm text-gray-800 hover:bg-gray-300 focus:outline-hidden dark:text-neutral-300 dark:hover:bg-neutral-700"
																	href="{{ route('lecturer.add-student', ['subject_id' => $assignment->subject_id, 'semester_id' => $assignment->semester_id]) }}" wire:navigate>
																	<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
																		<path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
																	</svg>
																	Add Students
																</a>
															</div>
														</div>
													</div>
												</td>
											</tr>
										@endforeach
									</tbody>
								</table>
							</div>

							<!-- ============ MOBILE CARDS (below md) ============ -->
							<div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
								@foreach ($teachingAssignments as $assignment)
									<div class="p-4" wire:key="card-{{ $assignment->id }}">
										<div class="flex items-start justify-between gap-3">
											<div>
												<p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->subject?->subject_name ?? "N/A" }}</p>
												<p class="mt-0.5 text-xs text-gray-500 dark:text-neutral-400">{{ $assignment->subject?->subject_code ?? "N/A" }}</p>
											</div>
											@if ($assignment->semester?->status === 'Y')
												<span class="inline-flex shrink-0 items-center gap-x-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">
													<span class="inline-block size-1.5 rounded-full bg-green-800 dark:bg-green-500"></span>
													Active
												</span>
											@else
												<span class="inline-flex shrink-0 items-center gap-x-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-800 dark:bg-gray-800/30 dark:text-gray-500">
													<span class="inline-block size-1.5 rounded-full bg-gray-800 dark:bg-gray-500"></span>
													Inactive
												</span>
											@endif
										</div>

										<div class="mt-3 grid grid-cols-2 gap-3">
											<div>
												<p class="text-xs text-gray-400 dark:text-neutral-500">Semester</p>
												<p class="text-sm text-gray-700 dark:text-neutral-300">
													Semester {{ $assignment->semester->term ?? 'N/A' }} - {{ $assignment->semester->academic_year ?? 'N/A' }}
												</p>
											</div>
											<div>
												<p class="text-xs text-gray-400 dark:text-neutral-500">Students Enrolled</p>
												<p class="text-sm text-gray-700 dark:text-neutral-300">{{ $assignment->enrollments_count ?? 0 }} students</p>
											</div>
										</div>

										<div class="mt-4 flex gap-2">
											<a href="{{ route('lecturer.subjectscore', ['subject_id' => $assignment->subject_id, 'semester_id' => $assignment->semester_id]) }}" wire:navigate
												class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
												View Results
											</a>
											<a href="{{ route('lecturer.add-student', ['subject_id' => $assignment->subject_id, 'semester_id' => $assignment->semester_id]) }}" wire:navigate
												class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-neutral-300 dark:hover:bg-neutral-700">
												Add Students
											</a>
										</div>
									</div>
								@endforeach
							</div>

						@else
							<!-- Empty State -->
							<div class="p-8 text-center">
								<div class="text-gray-500 dark:text-neutral-400">
									<svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
											d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z">
										</path>
									</svg>
									<p class="text-lg font-medium">No teaching assignments</p>
									<p class="text-sm">You don't have any subjects assigned for this semester. Please contact the administrator if this seems incorrect.</p>
								</div>
							</div>
						@endif

						<!-- Footer -->
						<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<p class="text-sm text-gray-600 dark:text-neutral-400">
								Showing
								<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $teachingAssignments->firstItem() ?? 0 }}</span>
								<span class="mx-1">to</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $teachingAssignments->lastItem() ?? 0 }}</span>
								<span class="mx-1">of</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $teachingAssignments->total() }}</span>
								<span class="ml-1">results</span>
							</p>
							<div class="inline-flex gap-x-2">
								{{ $teachingAssignments->links() }}
							</div>
						</div>
						<!-- End Footer -->
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Flash messages -->
	@if (session()->has("success"))
		<div class="mx-auto max-w-[85rem] px-4">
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
		<div class="mx-auto max-w-[85rem] px-4">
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

@script
<script>
    const reinitPreline = () => window.HSStaticMethods?.autoInit();
    document.addEventListener('livewire:navigated', reinitPreline);
    Livewire.hook('morphed', reinitPreline);
</script>
@endscript
