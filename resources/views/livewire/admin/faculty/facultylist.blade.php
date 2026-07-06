<div>
	<!-- Table Section -->
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<!-- Card -->
		<div class="flex flex-col">
			<div class="-m-1.5 overflow-x-auto">
				<div class="inline-block min-w-full p-1.5 align-middle">
					<!-- Card wrapper -->
					<div class="skydash-card overflow-hidden">
						<!-- Header (title + button) -->
						<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<div>
								<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Faculty</h2>
								<p class="text-sm text-gray-600 dark:text-neutral-400">All Faculty List in University.</p>
							</div>

							<div class="inline-flex gap-x-2">
								<a
									class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90"
									href="/admin/faculty/addfaculty">
									<!-- plus icon -->
									<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path d="M5 12h14" />
										<path d="M12 5v14" />
									</svg>
									Add Faculty
								</a>
							</div>
						</div>

						<!-- Table -->
						<table class="skydash-table">
							<thead class="skydash-thead">
								<tr>
									<th scope="col" class="text-left">Faculty Name</th>
									<th scope="col" class="text-left">Faculty Code</th>
									<th scope="col" class="text-left">Action</th>
								</tr>
							</thead>

							<tbody class="skydash-tbody">
								@forelse ($facultys as $faculty)
									<tr wire:key="{{ $faculty->faculty_id }}">
										<td>
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $faculty->faculty_name }}</span>
										</td>
										<td >
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $faculty->faculty_code }}</span>
										</td>

										<!-- Actions Column -->
										<td class="space-x-2 whitespace-nowrap">
											<div class="flex gap-2">
												{{-- Edit (blue) --}}
												<a href="/admin/faculty/editfaculty/{{ $faculty->faculty_id }}"
													class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">
													<svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
														stroke="currentColor" stroke-width="1.5">
														<path stroke-linecap="round" stroke-linejoin="round"
															d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
														<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487" />
													</svg>
													Edit
												</a>

												{{-- Option 1: Disabled Button with Detailed Hover Tooltip --}}
												@if ($this->canDelete($faculty->faculty_id))
													{{-- Safe to Delete - Clickable Button with Green Tooltip --}}
													<div class="group relative">
														<button wire:click="delete({{ $faculty->faculty_id }})"
															class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">
															<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
																stroke="currentColor" class="size-4">
																<path stroke-linecap="round" stroke-linejoin="round"
																	d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
															</svg>
															Delete
														</button>

														{{-- Safe to Delete Tooltip - Green Theme --}}
														<div
															class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-64 -translate-x-1/2 transform rounded-lg bg-green-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
															<div class="text-center">
																<div class="mb-2 font-semibold text-green-300">
																	{{-- Check mark icon --}}
																	<svg class="mx-auto mb-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
																		<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
																	</svg>
																	Safe to Delete
																</div>
																<div class="space-y-1 text-left">
																	<div class="text-gray-200">This faculty has no dependencies:</div>
																	<div class="text-green-300">• No lecturers assigned</div>
																	<div class="text-green-300">• No courses attached</div>
																	<div class="mt-2 border-t border-green-700 pt-2 text-gray-300">
																		Click to delete this faculty safely
																	</div>
																</div>
															</div>
															<!-- Tooltip arrow -->
															<div
																class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-green-900">
															</div>
														</div>
													</div>
												@else
													@php
														$lecturerCount = \App\Models\Lecturer::where('faculty_id', $faculty->faculty_id)->count();
														$courseCount = \App\Models\Course::where('faculty_id', $faculty->faculty_id)->count();
													@endphp

													<div class="group relative">
														<button disabled
															class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg bg-gray-400 px-3 py-1.5 text-sm font-medium text-gray-200">
															<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
																stroke="currentColor" class="size-4">
																<path stroke-linecap="round" stroke-linejoin="round"
																	d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
															</svg>
															Delete
														</button>

														<!-- Rich Tooltip with Dependencies Details -->
														<div
															class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-80 -translate-x-1/2 transform rounded-lg bg-gray-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
															<div class="text-center">
																<div class="mb-2 font-semibold text-yellow-300">
																	{{-- Warning icon --}}
																	<svg class="mx-auto mb-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
																		<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
																			d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z">
																		</path>
																	</svg>
																	Cannot Delete Faculty
																</div>
																<div class="space-y-1 text-left">
																	<div class="text-gray-200">This faculty has dependencies:</div>
																	@if ($lecturerCount > 0)
																		<div class="text-red-300">• {{ $lecturerCount }} lecturer(s) assigned</div>
																	@endif
																	@if ($courseCount > 0)
																		<div class="text-red-300">• {{ $courseCount }} course(s) attached</div>
																	@endif
																	<div class="mt-2 border-t border-gray-600 pt-2 text-gray-300">
																		Remove or reassign these items first
																	</div>
																</div>
															</div>
															<!-- Tooltip arrow -->
															<div
																class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-gray-900">
															</div>
														</div>
													</div>
												@endif
											</div>
										</td>
									</tr>
								@empty
									<tr>
										<td colspan="4" class="h-px w-auto whitespace-nowrap py-8 text-center">
											<div class="text-gray-500 dark:text-neutral-400">
												<svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
													viewBox="0 0 24 24">
													<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
														d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
													</path>
												</svg>
												<p class="text-lg font-medium">No Faculty available</p>
												<p class="text-sm">Get started by adding your first Faculty</p>
											</div>
										</td>
									</tr>
								@endforelse
							</tbody>
						</table>
						<!-- Footer -->
						<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<p class="text-sm text-gray-600 dark:text-neutral-400">
								Showing
								<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $facultys->firstItem() ?? 0 }}</span>
								<span class="mx-1">to</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $facultys->lastItem() ?? 0 }}</span>
								<span class="mx-1">of</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $facultys->total() }}</span>
								<span class="ml-1">results</span>
							</p>
							<div class="inline-flex gap-x-2">
								{{ $facultys->links() }}
							</div>
						</div>
						<!-- End Footer -->
					</div>
					<!-- End Card -->
				</div>
			</div>
		</div>
	</div>
	<!-- End Table Section -->

	{{--
	OPTION 3 (COMMENTED OUT) - Modal Confirmation
	Uncomment this section to switch back to the modal approach

	<!-- Delete Confirmation Modal -->
	@if ($showDeleteConfirm)
		<div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
			<div class="mx-4 w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
				<div class="mb-4">
					<div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
						<svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
							stroke="currentColor">
							<path stroke-linecap="round" stroke-linejoin="round"
								d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
						</svg>
					</div>
				</div>

				<div class="text-center">
					<h3 class="text-lg font-medium text-gray-900 dark:text-white">Delete Faculty</h3>
					<div class="mt-2">
						<p class="text-sm text-gray-500 dark:text-gray-400">
							Are you sure you want to delete "<strong>{{ $facultyToDelete?->faculty_name }}</strong>"?
						</p>

						@if (!empty($deletionWarnings))
							<div class="mt-4 rounded-md bg-yellow-50 p-4 dark:bg-yellow-900/20">
								<div class="flex">
									<div class="flex-shrink-0">
										<svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
											<path fill-rule="evenodd"
												d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
												clip-rule="evenodd" />
										</svg>
									</div>
									<div class="ml-3">
										<h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
											Warning: Dependencies Found
										</h3>
										<div class="mt-2 text-sm text-yellow-700 dark:text-yellow-300">
											<ul class="list-disc space-y-1 pl-5">
												@foreach ($deletionWarnings as $warning)
													<li>{{ $warning }}</li>
												@endforeach
											</ul>
										</div>
									</div>
								</div>
							</div>
						@endif

						<p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
							This action cannot be undone.
						</p>
					</div>
				</div>

				<div class="mt-6 flex gap-3">
					<button wire:click="cancelDelete"
						class="flex-1 rounded-md bg-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-400 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">
						Cancel
					</button>
					<button wire:click="delete"
						class="flex-1 rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
						{{ !empty($deletionWarnings) ? 'Delete Anyway' : 'Delete' }}
					</button>
				</div>
			</div>
		</div>
	@endif
	--}}
</div>
