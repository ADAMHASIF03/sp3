<div>
	<!-- Table Section -->
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<div class="flex flex-col">
			<div class="-m-1.5 overflow-x-auto">
				<div class="inline-block min-w-full p-1.5 align-middle">
					<div class="skydash-card">
						<!-- Header -->
						<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<div>
								<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Evaluate</h2>
								<p class="text-sm text-gray-600 dark:text-neutral-400">
									Evaluate All the Subject for this Semester
								</p>
							</div>
						</div>

						@if ($rows && $rows->count() > 0)
							<table class="skydash-table">
								<thead class="skydash-thead">
									<tr>
										<th scope="col" class="text-left">Semester</th>
										<th scope="col" class="text-left">Subject Code</th>
										<th scope="col" class="text-left">Subject Name</th>
										<th scope="col" class="text-left">Lecturer Name</th>
										<th scope="col" class="text-left">Action</th>
									</tr>
								</thead>

								<tbody class="skydash-tbody">
									@foreach ($rows as $index => $row)
										<tr wire:key="row-{{ $index }}" class="overflow-visible">

											{{-- Semester --}}
											<td class="h-px w-auto whitespace-nowrap">
												{{ $row['enrollment']->semester->academic_year ?? 'N/A' }} - Semester
												{{ $row['enrollment']->semester->term ?? 'N/A' }}
												<div class="text-xs text-gray-500">
													{{ \Carbon\Carbon::parse($row['enrollment']->semester->start_date)->format('M d, Y') }} -
													{{ \Carbon\Carbon::parse($row['enrollment']->semester->end_date)->format('M d, Y') }}
												</div>
											</td>

											{{-- Subject Code --}}
											<td class="h-px w-auto whitespace-nowrap">
												<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
													{{ $row['enrollment']->subject->subject_code ?? 'N/A' }}
												</span>
											</td>

											{{-- Subject Name --}}
											<td class="h-px w-auto whitespace-nowrap">
												<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
													{{ $row['enrollment']->subject->subject_name ?? 'N/A' }}
												</span>
											</td>

											{{-- Lecturer Name --}}
											<td class="h-px w-auto whitespace-nowrap">
												<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
													{{ $row['lecturer_name'] ?? 'No Lecturer Assigned' }}
												</span>
											</td>

											{{-- Action --}}
											<td class="h-px w-auto whitespace-nowrap overflow-visible">
												<div class="flex gap-2 overflow-visible">
													@if (!$row['assignment'])
														{{-- No Lecturer Assigned --}}
														<div class="group relative">
															<button disabled
																class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg bg-gray-400 px-3 py-1.5 text-sm font-medium text-gray-200">
																<svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
																	stroke="currentColor" stroke-width="1.5">
																	<path stroke-linecap="round" stroke-linejoin="round"
																		d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1-1.964-1-2.732 0L3.732 16c-.77 1.333.192 3 1.732 3z" />
																</svg>
																Evaluate
															</button>
															<div
																class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-80 -translate-x-1/2 transform rounded-lg bg-gray-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
																<div class="text-center">
																	<div class="mb-2 font-semibold text-yellow-300">Evaluation Not Available</div>
																	<div class="space-y-1 text-left">
																		<div class="text-gray-200">This subject cannot be evaluated yet:</div>
																		<div class="text-yellow-300">• No lecturer has been assigned for this semester</div>
																		<div class="text-blue-300">• Waiting for admin to assign teaching staff</div>
																		<div class="mt-2 border-t border-gray-600 pt-2 text-gray-300">
																			Please check back later or contact administration
																		</div>
																	</div>
																</div>
																<div class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-gray-900"></div>
															</div>
														</div>

													@elseif (!$row['has_evaluated'])
														{{-- Active Evaluate Button - now passes lecturer_id too --}}
														<a href="{{ route('student.addevaluation', [
																'subject_id'  => $row['enrollment']->subject_id,
																'semester_id' => $row['enrollment']->semester_id,
																'lecturer_id' => $row['lecturer_id'],
															]) }}"
															class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700">
															<svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
																stroke="currentColor" stroke-width="1.5">
																<path stroke-linecap="round" stroke-linejoin="round"
																	d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
															</svg>
															Evaluate
														</a>

													@else
														{{-- Already Evaluated --}}
														<div class="group relative">
															<button disabled
																class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg bg-gray-400 px-3 py-1.5 text-sm font-medium text-gray-200">
																<svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
																	stroke="currentColor" stroke-width="1.5">
																	<path stroke-linecap="round" stroke-linejoin="round"
																		d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
																</svg>
																Evaluated
															</button>
															<div
																class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-auto min-w-48 max-w-sm -translate-x-1/2 transform whitespace-normal break-words rounded-lg bg-[var(--skydash-primary-600)] px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
																<div class="text-center">
																	<div class="mb-2 font-semibold text-white">Already Evaluated</div>
																	<div class="space-y-1 text-left">
																		<div class="leading-relaxed text-gray-100">
																			You have successfully submitted your evaluation for this lecturer.
																		</div>
																		<div class="border-t border-white/30 mt-2 pt-2 text-center text-gray-200">
																			Thank you for your feedback!
																		</div>
																	</div>
																</div>
																<div class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-[var(--skydash-primary-600)]"></div>
															</div>
														</div>
													@endif
												</div>
											</td>
										</tr>
									@endforeach
								</tbody>
							</table>
						@else
							<!-- Empty State -->
							<div class="p-8 text-center">
								<div class="text-gray-500 dark:text-neutral-400">
									<svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
											d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253z">
										</path>
									</svg>
									<p class="text-lg font-medium">No Subject Enrollment</p>
									<p class="text-sm">You don't have any subjects assigned for this semester. Please contact the administrator if this seems incorrect.</p>
								</div>
							</div>
						@endif

						<!-- Footer -->
						<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<p class="text-sm text-gray-600 dark:text-neutral-400">
								Showing
								<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $rows->count() }}</span>
								<span class="ml-1">results</span>
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
