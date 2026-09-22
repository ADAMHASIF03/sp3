<div>
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		@include('partials.report-export-status')

		<div class="skydash-card overflow-hidden">

			{{-- Header --}}
			<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<div>
					<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Report</h2>
					<p class="text-sm text-gray-600 dark:text-neutral-400">
						Evaluation results for all lecturers across the university.
					</p>
				</div>
			</div>

			{{-- Filters --}}
			<div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-3">
					<div class="w-full md:w-64">
						<div class="skydash-field-group">
							<div class="skydash-field-icon">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
								</svg>
							</div>
							<input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Lecturer..."
								class="skydash-input skydash-input--with-icon text-sm">
						</div>
					</div>

					<div class="w-full md:w-56">
						<select wire:model.live="academicSessionFilter" class="skydash-select text-sm">
							<option value="">All Sessions</option>
							@foreach ($academicSessions->groupBy('programme_type_id') as $sessions)
								<optgroup label="{{ $sessions->first()->programmeType?->name ?? 'Unspecified' }}">
									@foreach ($sessions as $session)
										<option value="{{ $session->academic_sessions_id }}">
											{{ $session->academic_year }} - Sem {{ $session->term }}@if ($session->status === 'Y') (Current)@endif
										</option>
									@endforeach
								</optgroup>
							@endforeach
						</select>
					</div>

					<div class="w-full md:w-48">
                        <select wire:model.live="facultyFilter" class="skydash-select text-sm">
                            <option value="">All Faculties</option>
                            @foreach ($faculties as $faculty)
                                <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full md:w-48">
                        <select wire:model.live="departmentFilter" class="skydash-select text-sm">
                                @disabled(blank($facultyFilter))>
                            <option value="">
                                {{ blank($facultyFilter) ? 'Select faculty first' : 'All Departments' }}
                            </option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->department_id }}">{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
				</div>

				<div class="flex items-center gap-2">
					<button type="button" wire:click="exportListToPdf"
						wire:loading.attr="disabled"
                        wire:target="exportListToPdf, academicSessionFilter, facultyFilter, departmentFilter, search"
    @disabled($exportStatus === 'queued' || blank($academicSessionFilter) || blank($facultyFilter))
						class="inline-flex items-center gap-x-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
						<svg wire:loading wire:target="exportListToPdf" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
							<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
							<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
						</svg>
						<span wire:loading.remove wire:target="exportListToPdf">Export List</span>
						<span wire:loading wire:target="exportListToPdf">Generating...</span>
					</button>

					<button wire:click="clearAllFilters" @disabled(!$this->hasActiveFilters())
						class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-40">
						Clear All
					</button>
				</div>
			</div>

			<div class="border-b px-6 py-2 text-xs text-gray-500 dark:text-neutral-400"
                style="border-color: var(--skydash-row-border);">
                @if (blank($academicSessionFilter) || blank($facultyFilter))
                    Select an academic session and a faculty to enable list export.
                @else
                    @php
                        $exportSession = $academicSessions->firstWhere('academic_sessions_id', $academicSessionFilter);
                        $exportFaculty = $faculties->firstWhere('faculty_id', $facultyFilter);
                        $exportDept    = $departments->firstWhere('department_id', $departmentFilter);
                    @endphp
                    Export akan meliputi:
                    <span class="font-medium text-gray-700 dark:text-neutral-300">
                        {{ $exportSession?->academic_year }} Sem {{ $exportSession?->term }}
                        &middot; {{ $exportFaculty?->faculty_name }}
                        @if ($exportDept)
                            &middot; {{ $exportDept->name }}
                        @endif
                        &middot; {{ $reportData->total() }} rekod
                    </span>
                @endif
            </div>

			@if ($reportData->count() > 0)

				{{-- DESKTOP --}}
				<div class="hidden overflow-x-auto md:block">
					<table class="skydash-table">
						<thead class="skydash-thead">
							<tr>
								<th scope="col" class="text-left">Lecturer Name</th>
								<th scope="col" class="text-left">Staff No.</th>
								<th scope="col" class="text-left">Course Code</th>
								<th scope="col" class="text-left">Course Name</th>
								<th scope="col" class="text-left">Jumlah Purata Markah</th>
								<th scope="col" class="text-left">Status</th>
								<th scope="col" class="text-left">Actions</th>
							</tr>
						</thead>
						<tbody class="skydash-tbody">
							@foreach ($reportData as $assignment)
								<tr wire:key="row-{{ $assignment->id }}">
									<td class="font-medium">
										<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->lecturer?->user?->name ?? 'N/A' }} </span>
										<div class="text-xs text-gray-500">
											{{ $assignment->lecturer?->faculty?->faculty_name ?? 'No faculty' }}
										</div>
										<div class="text-xs text-gray-500">
											{{ $assignment->academicSession?->academic_year ?? 'N/A' }} —
											Sem {{ $assignment->academicSession?->term ?? 'N/A' }}
										</div>
									</td>
									<td class="whitespace-nowrap">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->lecturer?->staff_number ?? 'N/A' }}</span>
                                    </td>
									<td class="whitespace-nowrap">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->course?->course_code ?? 'N/A' }}</span>
                                    </td>
									<td class="skydash-td--wrap h-px max-w-[28rem]">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->course?->course_name ?? 'N/A' }}</span>
                                    </td>

									<td class="whitespace-nowrap">
										@if ((int) $assignment->respondent_count === 0)
											<span class="text-sm text-gray-400">—</span>
										@else
											<span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
												{{ number_format($this->normalizedScore($assignment->avg_score, $assignment->respondent_count), 2) }}
											</span>
											<span class="text-xs text-gray-500">/60.00</span>
											<div class="text-xs text-gray-500">
												{{ $assignment->respondent_count }} {{ Str::plural('respondent', $assignment->respondent_count) }}
											</div>
										@endif
									</td>
									<td class="whitespace-nowrap">
										<span class="{{ $this->bandColor($assignment->avg_score, $assignment->respondent_count) }} text-sm font-semibold">
											{{ $this->bandFor($assignment->avg_score, $assignment->respondent_count) }}
										</span>
									</td>
									<td class="whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.report.view', [
                                                    'lecturer_id' => $assignment->lecturer_id,
                                                    'course_id' => $assignment->course_id,
                                                    'academic_sessions_id' => $assignment->academic_sessions_id,
                                                ]) }}" wire:navigate
                                                class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                View
                                            </a>

                                            <button type="button" wire:click="exportToPdf({{ $assignment->id }})"
                                                wire:loading.attr="disabled" wire:target="exportToPdf({{ $assignment->id }})"
                                                @disabled($exportStatus === 'queued' || (int) $assignment->respondent_count === 0)
                                                class="inline-flex items-center gap-x-2 rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                                                <svg wire:loading.remove wire:target="exportToPdf({{ $assignment->id }})"
                                                    class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                                                </svg>
                                                <svg wire:loading wire:target="exportToPdf({{ $assignment->id }})"
                                                    class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                                                </svg>
                                                <span wire:loading.remove wire:target="exportToPdf({{ $assignment->id }})">Download</span>
                                                <span wire:loading wire:target="exportToPdf({{ $assignment->id }})">Generating…</span>
                                            </button>
                                        </div>
                                    </td>
								</tr>
							@endforeach
						</tbody>

                        <tfoot class="border-t-2" style="border-color: var(--skydash-row-border);">
                            <tr class="bg-gray-50 dark:bg-neutral-800/50">
                                <td colspan="4" class="px-6 py-4 text-sm font-semibold text-gray-800 dark:text-neutral-200">
                                    Purata Keseluruhan Jabatan
                                    <span class="ml-2 font-normal text-gray-500 dark:text-neutral-400">
                                        ({{ $summary['courses_scored'] }} daripada {{ $summary['courses_total'] }} kursus dinilai)
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm font-semibold text-gray-800 dark:text-neutral-200">
                                    @if ($summary['average'] !== null)
                                        {{ number_format($summary['average'], 2) }}<span class="text-gray-400">/60.00</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        </tfoot>
					</table>
				</div>

				{{-- MOBILE --}}
				<div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
					@foreach ($reportData as $assignment)
						<div class="p-4" wire:key="card-{{ $assignment->id }}">
							<div class="flex items-start justify-between gap-3">
								<div>
									<p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
										{{ $assignment->lecturer?->user?->name ?? 'N/A' }}
									</p>
									<p class="mt-0.5 text-xs text-gray-500 dark:text-neutral-400">
										{{ $assignment->lecturer?->faculty?->faculty_name ?? 'No faculty' }}
									</p>
								</div>
								<span class="{{ $this->bandColor($assignment->avg_score, $assignment->respondent_count) }} shrink-0 text-xs font-semibold">
									{{ $this->bandFor($assignment->avg_score, $assignment->respondent_count) }}
								</span>
							</div>

							<p class="mt-2 text-sm text-gray-700 dark:text-neutral-300">
								{{ $assignment->course?->course_code ?? 'N/A' }} — {{ $assignment->course?->course_name ?? 'N/A' }}
							</p>

							<div class="mt-3 grid grid-cols-2 gap-3">
								<div>
									<p class="text-xs text-gray-400 dark:text-neutral-500">Jumlah Purata Markah</p>
									<p class="text-sm text-gray-700 dark:text-neutral-300">
										@if ((int) $assignment->respondent_count === 0)
											—
										@else
											{{ number_format($this->normalizedScore($assignment->avg_score, $assignment->respondent_count), 2) }}/60.00
										@endif
									</p>
								</div>
								<div>
									<p class="text-xs text-gray-400 dark:text-neutral-500">Respondents</p>
									<p class="text-sm text-gray-700 dark:text-neutral-300">{{ $assignment->respondent_count ?? 0 }}</p>
								</div>
							</div>

							<div class="mt-4 flex gap-2">
								<a href="{{ route('admin.report.view', [
									'lecturer_id' => $assignment->lecturer_id,
									'course_id' => $assignment->course_id,
									'academic_sessions_id' => $assignment->academic_sessions_id,
								]) }}" wire:navigate
									class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 dark:border-neutral-600 dark:text-neutral-300">
									View
								</a>
								<button wire:click="exportToPdf({{ $assignment->id }})"
									@disabled($exportStatus === 'queued' || (int) $assignment->respondent_count === 0)
									class="inline-flex flex-1 items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">
									Download
								</button>
							</div>
						</div>
					@endforeach
				</div>

			@else
				<div class="p-8 text-center text-gray-500 dark:text-neutral-400">
					<p class="text-lg font-medium">No reports found</p>
					<p class="text-sm">No teaching assignments match your filters.</p>
				</div>
			@endif

			{{-- Footer --}}
			<div class="grid gap-3 border-t px-6 py-4 md:flex md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<p class="text-sm text-gray-600 dark:text-neutral-400">
					@if ($reportData->total() > 0)
						Showing
						<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->firstItem() }}</span>
						to
						<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->lastItem() }}</span>
						of
						<span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->total() }}</span>
						results
					@else
						No results to display
					@endif
				</p>
				<div class="[&_p]:!hidden">{{ $reportData->links() }}</div>
			</div>
		</div>
	</div>
</div>
