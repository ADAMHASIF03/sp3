<div>
	<!-- Table Section -->
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<div class="flex flex-col">
			<div class="w-full">
				<div class="w-full">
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

                            @if ($rows->isNotEmpty())
                                @php $done = $rows->where('has_evaluated', true)->count(); @endphp
                                <span class="pill pill-muted">{{ $done }} of {{ $rows->count() }} done</span>
                            @endif
                        </div>

                        @if ($currentAcademicSession && ! $evaluationOpen)
                            <div class="border-b bg-amber-50 px-6 py-3 dark:bg-amber-900/20" style="border-color: var(--skydash-row-border);">
                                <div class="flex items-start gap-x-2">
                                    <svg class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                    </svg>
                                    <p class="text-sm text-amber-800 dark:text-amber-200">
                                        The evaluation period for this semester is not currently open.
                                        Please check back later, or contact your faculty office if you think this is a mistake.
                                    </p>
                                </div>
                            </div>
                        @endif

						@if ($rows && $rows->count() > 0)

							<!-- ============ DESKTOP TABLE (md and up) ============ -->
							<div class="hidden overflow-x-auto md:block">
								<table class="skydash-table">
									<thead class="skydash-thead">
										<tr>
											<th scope="col" class="text-left">Courses Code</th>
											<th scope="col" class="text-left">Courses Name</th>
											<th scope="col" class="text-left">Lecturer</th>
											<th scope="col" class="text-left">Status</th>
											<th scope="col" class="text-left">Actions</th>
										</tr>
									</thead>

									<tbody class="skydash-tbody">
										@foreach ($rows as $row)
											<tr wire:key="row-{{ $row['enrollment']->course_id }}-{{ $row['lecturer_id'] ?? 'none' }}">

												<td class="h-px w-auto whitespace-nowrap">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
														{{ $row['enrollment']->course->course_code ?? 'N/A' }}
													</span>
												</td>

												<td class="skydash-td--wrap h-px max-w-[28rem]">
													<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
														{{ $row['enrollment']->course->course_name ?? 'N/A' }}
													</span>
												</td>

												<td class="skydash-td--wrap h-px max-w-[20rem]">
													<span class="text-sm text-gray-800 dark:text-neutral-200">
														{{ $row['lecturer_name'] ?? 'No lecturer assigned' }}
													</span>
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													@if (! $row['assignment'])
                                                        <span class="pill pill-warning">No lecturer assigned</span>
                                                    @elseif ($row['has_evaluated'])
                                                        <span class="pill pill-success">Completed</span>
                                                    @elseif (! $evaluationOpen)
                                                        <span class="pill pill-muted">Evaluation closed</span>
                                                    @else
                                                        <span class="pill pill-muted">Pending</span>
                                                    @endif
												</td>

												<td class="h-px w-auto whitespace-nowrap">
													@if (! $row['assignment'])
                                                    <span class="text-sm text-gray-500 dark:text-neutral-400">Not available yet</span>
                                                    @elseif ($row['has_evaluated'])
                                                    <span class="text-sm text-gray-500 dark:text-neutral-400">Thank you</span>
                                                    @elseif (! $evaluationOpen)
                                                    <span class="text-sm text-gray-500 dark:text-neutral-400">Evaluation closed</span>
                                                    @else
                                                    <a href="{{ route('student.addevaluation', [
                                                        'course_id'            => $row['enrollment']->course_id,
                                                        'academic_sessions_id' => $row['enrollment']->academic_sessions_id,
                                                        'lecturer_id'          => $row['lecturer_id'],
                                                    ]) }}" wire:navigate
                                                    class="inline-flex items-center gap-x-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                        stroke="currentColor" class="size-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M16.862 4.487l1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                    </svg>
                                                    Evaluate
                                                    </a>
                                                    @endif
												</td>
											</tr>
										@endforeach
									</tbody>
								</table>
							</div>

							<!-- ============ MOBILE CARDS (below md) ============ -->
							<div class="divide-y divide-line md:hidden">
								@foreach ($rows as $row)
									<div class="p-4" wire:key="card-{{ $row['enrollment']->course_id }}-{{ $row['lecturer_id'] ?? 'none' }}">
										<div class="flex items-start justify-between gap-3">
											<div class="min-w-0">
												<p class="text-[13.5px] font-semibold text-ink dark:text-neutral-200">
													{{ $row['enrollment']->course->course_name ?? 'N/A' }}
												</p>
												<p class="mt-0.5 text-xs text-muted">
													{{ $row['enrollment']->course->course_code ?? 'N/A' }}
												</p>
											</div>

											@if (! $row['assignment'])
                                            <span class="pill pill-warning">Pending</span>
                                            @elseif ($row['has_evaluated'])
                                            <span class="pill pill-success">Done</span>
                                            @elseif (! $evaluationOpen)
                                            <span class="pill pill-muted">Closed</span>
                                            @else
                                            <span class="pill pill-muted">To do</span>
                                            @endif
										</div>

										<div class="mt-3">
											<p class="text-xs font-semibold uppercase leading-4 tracking-[0.04em] text-muted">Lecturer</p>
											<p class="mt-0.5 text-[13.5px] text-ink dark:text-neutral-300">
												{{ $row['lecturer_name'] ?? 'Not assigned' }}
											</p>
										</div>

										<div class="mt-4">
											@if (! $row['assignment'])
                                            <p class="rounded-lg bg-canvas px-3.5 py-2.5 text-[13.5px] leading-[1.4] text-muted dark:bg-neutral-800">
                                                No lecturer has been assigned to this course yet. Check back later, or contact the administrator if this seems wrong.
                                            </p>
                                            @elseif ($row['has_evaluated'])
                                            <p class="rounded-lg bg-canvas px-3.5 py-2.5 text-[13.5px] text-muted dark:bg-neutral-800">
                                                You have submitted this evaluation. Thank you for your feedback.
                                            </p>
                                            @elseif (! $evaluationOpen)
                                            <p class="rounded-lg bg-canvas px-3.5 py-2.5 text-[13.5px] text-muted dark:bg-neutral-800">
                                                The evaluation period is not currently open for this semester.
                                            </p>
                                            @else
                                            <a href="{{ route('student.addevaluation', [
                                                    'course_id'            => $row['enrollment']->course_id,
                                                    'academic_sessions_id' => $row['enrollment']->academic_sessions_id,
                                                    'lecturer_id'          => $row['lecturer_id'],
                                                ]) }}" wire:navigate class="inline-flex w-full items-center justify-center rounded-lg bg-brand-800 px-4 py-2.5 text-[13.5px] font-semibold text-white transition hover:bg-brand-900 sm:w-auto">
                                                Evaluate
                                            </a>
                                            @endif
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
								<p class="text-[15px] font-semibold text-ink dark:text-white">No courses to evaluate</p>
								<p class="mx-auto mt-1 max-w-md text-[13.5px] text-muted">
									You have no course enrolments for the current academic session. Contact the administrator if this seems incorrect.
								</p>
							</div>
                        @endif
						<!-- Footer -->
						<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<p class="text-sm text-gray-600 dark:text-neutral-400">
								Showing
								<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $rows->count() }}</span>
								<span class="ml-1">{{ Str::plural('result', $rows->count()) }}</span>
							</p>
						</div>
						<!-- End Footer -->
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
