<div>
	<!-- Flash Messages -->
	@if (session()->has("success"))
		<div class="mb-4 rounded-lg bg-green-50 p-4 text-sm text-green-800 dark:bg-green-800/10 dark:text-green-400">
			{{ session("success") }}
		</div>
	@endif

	@if (session()->has("error"))
		<div class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-800/10 dark:text-red-400">
			{{ session("error") }}
		</div>
	@endif

	<!-- Table Section -->
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		<!-- Card -->
		<div class="flex flex-col">
			<div class="-m-1.5 overflow-x-auto">
				<div class="inline-block min-w-full p-1.5 align-middle">
					<!-- Card wrapper -->
					<div class="skydash-card overflow-hidden">
						<!-- Header (title + button + search) -->
						<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<div>
								<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Semester</h2>
								<p class="text-sm text-gray-600 dark:text-neutral-400">All Semester List in University.</p>
							</div>

							<div class="inline-flex gap-x-2">
								<!-- Add Button -->
								<a href="/admin/semester/addsemester"
									class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
									<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<path d="M5 12h14" />
										<path d="M12 5v14" />
									</svg>
									Add Semester
								</a>
							</div>
						</div>

						<!-- 👇 NEW: Filter by Programme Type -->
						<div class="border-b px-6 py-3 flex items-center gap-x-3" style="border-color: var(--skydash-row-border);">
							<label class="text-sm text-gray-600 dark:text-neutral-400">Filter by Programme:</label>
							<select wire:model.live="filterProgramme"
								class="rounded-lg border-gray-200 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
								<option value="">All Programmes</option>
								<option value="diploma">Diploma</option>
								<option value="certificate">Certificate</option>
								<option value="degree">Degree</option>
								<option value="masters">Masters</option>
							</select>
						</div>

                    <!-- Table -->
                    <table class="skydash-table">
                        <thead class="skydash-thead">
                            <tr>
                                <th scope="col" class="text-left">Academic Year</th>
                                <th scope="col" class="text-left">Term</th>
                                <th scope="col" class="text-left">Programme Type</th>
                                <th scope="col" class="text-left">Start Date</th>
                                <th scope="col" class="text-left">End Date</th>
                                <th scope="col" class="text-left">Status</th>
                                <th scope="col" class="text-left">Action</th>
                            </tr>
                        </thead>

                        <tbody class="skydash-tbody">
                            @forelse($semesters as $semester)
                                <tr wire:key="semester-{{ $semester->semester_id }}">
                                    <td class="font-medium">{{ $semester->academic_year }}</td>
                                    <td>Semester {{ $semester->term }}</td>

                                    {{-- Programme Type Badge --}}
                                    <td>
                                        @if($semester->programme_type)
                                            @php
                                                $colours = [
                                                    'diploma'     => 'bg-blue-100 text-blue-800 dark:bg-blue-800/30 dark:text-blue-400',
                                                    'certificate' => 'bg-purple-100 text-purple-800 dark:bg-purple-800/30 dark:text-purple-400',
                                                    'degree'      => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800/30 dark:text-yellow-400',
                                                    'masters'     => 'bg-pink-100 text-pink-800 dark:bg-pink-800/30 dark:text-pink-400',
                                                ];
                                                $colour = $colours[$semester->programme_type] ?? 'bg-gray-100 text-gray-800';
                                            @endphp
                                            <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-medium {{ $colour }}">
                                                {{ ucfirst($semester->programme_type) }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400 dark:text-neutral-500">— Not Set —</span>
                                        @endif
                                    </td>

                                    <td>{{ \Carbon\Carbon::parse($semester->start_date)->format("M d, Y") }}</td>
                                    <td>{{ \Carbon\Carbon::parse($semester->end_date)->format("M d, Y") }}</td>

                                    <td>
                                        @if ($semester->status === "Y")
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

                                    <td>
                                        {{-- 👇 Edit Button - always visible for all semesters --}}
                                        <a href="{{ route('admin.semester.editsemester', $semester->semester_id) }}"
                                            class="inline-flex items-center gap-x-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                stroke="currentColor" class="size-4">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                            </svg>
                                            Edit
                                        </a>

                                        {{-- Activate / Deactivate based on status --}}
                                        @if ($semester->status === "Y")
                                            <div class="group relative inline-block">
                                                <button disabled
                                                    class="inline-flex cursor-not-allowed items-center gap-x-2 rounded-lg bg-gray-400 px-3 py-2 text-sm font-semibold text-gray-200">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                        stroke="currentColor" class="size-4">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                                    </svg>
                                                    Deactivate
                                                </button>

                                                <div class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-80 -translate-x-1/2 transform rounded-lg bg-gray-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
                                                    <div class="text-center">
                                                        <div class="mb-2 font-semibold text-yellow-300">Cannot Deactivate Current Semester</div>
                                                        <div class="space-y-1 text-left">
                                                            <div class="text-gray-200">This semester is currently active:</div>
                                                            <div class="text-green-300">• Students are enrolled and evaluating</div>
                                                            <div class="text-green-300">• Lecturers are actively teaching</div>
                                                            <div class="text-blue-300">• System requires one active semester per programme</div>
                                                            <div class="mt-2 border-t border-gray-600 pt-2 text-center text-gray-300">
                                                                Activate a different semester to change the active one
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-gray-900"></div>
                                                </div>
                                            </div>
                                        @else
                                            <label for="activate-confirm-{{ $semester->semester_id }}"
                                                class="inline-flex cursor-pointer items-center gap-x-2 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-700">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                                    stroke="currentColor" class="size-4">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                                Activate
                                            </label>

                                            <input type="checkbox" id="activate-confirm-{{ $semester->semester_id }}" class="delete-confirm">

                                            <div class="delete-confirm-modal">
                                                <div class="skydash-card mx-4 max-w-lg">
                                                    <h3 class="mb-4 text-lg font-semibold text-green-600">Activate Semester</h3>
                                                    <p class="mb-6 text-gray-600 dark:text-gray-300">
                                                        <strong>Are you sure you want to activate this semester?</strong><br><br>
                                                        This will:<br>
                                                        • Deactivate the current active semester for the same programme type<br>
                                                        • Make this semester the new active semester<br>
                                                        • Students and lecturers will only see this semester's data<br><br>
                                                        <strong>Academic Year:</strong> {{ $semester->academic_year }}<br>
                                                        <strong>Term:</strong> Semester {{ $semester->term }}<br>
                                                        <strong>Programme:</strong> {{ $semester->programme_type ? ucfirst($semester->programme_type) : 'Not Set' }}<br>
                                                        <strong>Period:</strong> {{ \Carbon\Carbon::parse($semester->start_date)->format("M d, Y") }} -
                                                        {{ \Carbon\Carbon::parse($semester->end_date)->format("M d, Y") }}
                                                    </p>
                                                    <div class="flex gap-3">
                                                        <label for="activate-confirm-{{ $semester->semester_id }}"
                                                            class="skydash-btn flex-1 cursor-pointer bg-gray-500 text-center text-white hover:bg-gray-600">
                                                            Cancel
                                                        </label>
                                                        <button wire:click="toggleStatus({{ $semester->semester_id }})"
                                                            class="skydash-btn flex-1 bg-green-600 text-white hover:bg-green-700">
                                                            Activate Semester
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-gray-500">
                                        No semesters found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

						<!-- Footer with Pagination -->
						<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
							style="border-color: var(--skydash-row-border);">
							<p class="text-sm text-gray-600 dark:text-neutral-400">
								Showing
								<span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $semesters->firstItem() ?? 0 }}</span>
								<span class="mx-1">to</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $semesters->lastItem() ?? 0 }}</span>
								<span class="mx-1">of</span>
								<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $semesters->total() }}</span>
								<span class="ml-1">results</span>
							</p>

							<div class="inline-flex gap-x-2">
								{{ $semesters->links() }}
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
