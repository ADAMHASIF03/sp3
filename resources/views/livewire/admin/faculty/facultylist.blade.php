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
						</div>

						<!-- Table -->
						<table class="skydash-table">
							<thead class="skydash-thead">
								<tr>
									<th scope="col" class="text-left">Faculty Name</th>
									<th scope="col" class="text-left">Faculty Code</th>
								</tr>
							</thead>

							<tbody class="skydash-tbody">
								@forelse ($facultys as $faculty)
									<tr wire:key="{{ $faculty->faculty_id }}">
										<td>
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $faculty->faculty_name }}</span>
										</td>
										<td>
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $faculty->faculty_code }}</span>
										</td>
									</tr>
								@empty
									<tr>
										<td colspan="2" class="h-px w-auto whitespace-nowrap py-8 text-center">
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
</div>
