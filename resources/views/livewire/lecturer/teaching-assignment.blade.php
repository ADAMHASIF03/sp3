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
                                    @if ($activeSessions->isEmpty())
                                        No active academic session
                                    @else
                                        Active:
                                        {{ $activeSessions->map(fn ($s) => "Term {$s->term}, {$s->academic_year}")->join(' | ') }}
                                    @endif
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
											<th scope="col" class="text-left">Academic Session</th>
											<th scope="col" class="text-left">Academic Year</th>
											<th scope="col" class="text-left">Courses Code</th>
											<th scope="col" class="text-left">Courses Name</th>
											<th scope="col" class="text-left">Students Enrolled</th>
											<th scope="col" class="text-mid">Actions</th>
										</tr>
									</thead>

									<tbody class="skydash-tbody">
										@foreach ($teachingAssignments as $assignment)
											<tr wire:key="row-{{ $assignment->id }}">
												<td class="skydash-td--wrap h-px max-w-[28rem]">
													Academic Session {{ $assignment->academicSession->term ?? 'N/A' }} - {{ $assignment->academicSession->academic_year ?? 'N/A' }}
													<div class="text-xs text-gray-500">
														@if ($assignment->academicSession)
															{{ \Carbon\Carbon::parse($assignment->academicSession->start_date)->format('M d, Y') }} -
															{{ \Carbon\Carbon::parse($assignment->academicSession->end_date)->format('M d, Y') }}
														@endif
													</div>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													@if ($assignment->academicSession?->status === 'Y')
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
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->course?->course_code ?? "N/A" }}</span>
												</td>

												<td class="skydash-td--wrap h-px max-w-[28rem]">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->course?->course_name ?? "N/A" }}</span>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													<span class="text-sm text-gray-800 dark:text-neutral-200">{{ $assignment->enrollments_count ?? 0 }} &nbsp; students</span>
												</td>

												<!-- Actions: Preline dropdown -->
												<td class="whitespace-nowrap">
                                                    <a href="{{ route('lecturer.subjectscore', [
                                                            'course_id' => $assignment->course_id,
                                                            'academic_sessions_id' => $assignment->academic_sessions_id,
                                                        ]) }}" wire:navigate
                                                        class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                                            <circle cx="12" cy="12" r="3"/>
                                                        </svg>
                                                        View Results
                                                    </a>
											</tr>
										@endforeach
									</tbody>
								</table>
							</div>

						<!-- ============ MOBILE CARDS (below md) ============ -->
                        <div class="divide-y divide-line md:hidden">
                            @foreach ($teachingAssignments as $assignment)
                                <div class="p-4" wire:key="card-{{ $assignment->id }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-[13.5px] font-semibold text-ink dark:text-neutral-200">{{ $assignment->course?->course_name ?? 'N/A' }}</p>
                                            <p class="mt-0.5 text-xs text-muted">{{ $assignment->course?->course_code ?? 'N/A' }}</p>
                                        </div>

                                        @if ($assignment->academicSession?->status === 'Y')
                                            <span class="inline-flex shrink-0 items-center gap-x-1.5 rounded-full bg-success-tint px-2.5 py-1 text-xs font-semibold text-success">
                                                <span class="inline-block size-1.5 rounded-full bg-success"></span>
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-flex shrink-0 items-center gap-x-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-semibold text-muted">
                                                <span class="inline-block size-1.5 rounded-full bg-muted"></span>
                                                Inactive
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 grid grid-cols-2 gap-3">
                                        <div>
                                            <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Academic session</p>
                                            <p class="mt-0.5 text-[13.5px] text-ink dark:text-neutral-300">
                                                Semester {{ $assignment->academicSession?->term ?? 'N/A' }},
                                                {{ $assignment->academicSession?->academic_year ?? 'N/A' }}
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Students enrolled</p>
                                            <p class="mt-0.5 text-[13.5px] text-ink dark:text-neutral-300">{{ $assignment->enrollments_count ?? 0 }}</p>
                                        </div>
                                    </div>

                                    <div class="mt-4">
                                        <a href="{{ route('lecturer.subjectscore', ['course_id' => $assignment->course_id, 'academic_sessions_id' => $assignment->academic_sessions_id]) }}"
                                        wire:navigate
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-brand-800 px-3 py-2 text-[13.5px] font-semibold text-white transition hover:bg-brand-900">
                                            View results
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @else
                        <!-- Empty State -->
                        <div class="p-8 text-center">
                            <svg class="mx-auto mb-4 size-12 text-line" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z"/>
                            </svg>
                            <p class="text-[15px] font-semibold text-ink dark:text-white">No teaching assignments</p>
                            <p class="mt-1 text-[13.5px] text-muted">
                                You have no courses assigned for this academic session. Contact the administrator if this seems incorrect.
                            </p>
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
