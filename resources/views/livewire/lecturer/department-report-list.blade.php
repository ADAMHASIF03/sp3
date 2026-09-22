<div>
	<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
		@include('partials.report-export-status')

		<div class="skydash-card overflow-hidden">

			{{-- Header --}}
			<div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<div>
					<h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Laporan Jabatan</h2>
                    <p class="text-sm text-gray-600 dark:text-neutral-400">
                        Keputusan penilaian bagi pensyarah di {{ $department->name }}{{ $department->faculty ? ', ' . $department->faculty->faculty_name : '' }}.
                    </p>
				</div>
			</div>

			{{-- Filters --}}
			<div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
				style="border-color: var(--skydash-row-border);">
				<div class="flex flex-col gap-3 md:flex-row md:items-center">
					<div class="w-full md:w-64">
						<input type="text" wire:model.live.debounce.300ms="search"
							placeholder="Search lecturer..." class="skydash-input text-sm">
					</div>

					<div class="w-full md:w-125">
						<select wire:model.live="academicSessionFilter" class="skydash-select text-sm">
                            <option value="">All Sessions</option>
                           @foreach ($academicSessions as $session)
                                <option value="{{ $session->academic_sessions_id }}">
                                   {{ $session->academic_year }} — Sem {{ $session->term }} ({{ $session->session_code }}) — {{ $session->programmeType->name ?? 'No type' }}
                                    @if ($session->status === 'Y') (Aktif) @endif
                                </option>
                            @endforeach
                        </select>
					</div>
				</div>

				<div class="flex items-center gap-2">
                    <button type="button" wire:click="exportListToPdf"
                        wire:loading.attr="disabled" wire:target="exportListToPdf"
                        @disabled($exportStatus === 'queued' || blank($academicSessionFilter))
                        class="inline-flex items-center gap-x-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">

                        <svg wire:loading wire:target="exportListToPdf" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="exportListToPdf">Export PDF</span>
                        <span wire:loading wire:target="exportListToPdf">Generating...</span>

                    </button>

                    <button wire:click="clearAllFilters"
                        class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                        Clear All
                    </button>
                </div>
			</div>
            @if (blank($academicSessionFilter))
                <p class="border-b px-6 pb-3 text-xs text-gray-500 dark:text-neutral-400"
                style="border-color: var(--skydash-row-border);">
                    Select an academic session to enable PDF export.
                </p>
            @endif

			@if ($reportData->count() > 0)

				{{-- DESKTOP TABLE --}}
				<div class="hidden overflow-x-auto md:block">
					<table class="skydash-table">
						<thead class="skydash-thead">
							<tr>
								<th scope="col" class="text-left">Lecturer Name</th>
								<th scope="col" class="text-left">Staff Number</th>
								<th scope="col" class="text-left">Course Code</th>
								<th scope="col" class="text-left">Course Name</th>
								<th scope="col" class="text-left">Average Score</th>
								<th scope="col" class="text-left">Performance Level</th>
								<th scope="col" class="text-left">Actions</th>
							</tr>
						</thead>
						<tbody class="skydash-tbody">
							@foreach ($reportData as $assignment)
								<tr wire:key="row-{{ $assignment->id }}">
									<td class="skydash-td--wrap h-px max-w-[28rem]">
										<span class="text-sm text-gray-800 dark:text-neutral-200">{{ $assignment->lecturer?->user?->name ?? 'N/A' }}</span>
										<span class="text-xs text-gray-800 dark:text-neutral-200">
											{{ $assignment->academicSession?->academic_year ?? 'N/A' }} —
											Sem {{ $assignment->academicSession?->term ?? 'N/A' }}
                                        </span>
									</td>
									<td class="skydash-td--wrap h-px max-w-[28rem]">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $assignment->lecturer?->staff_number ?? 'N/A' }}</span>
                                    </td>
									<td class="skydash-td--wrap h-px max-w-[28rem]">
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
                                        @endif
                                    </td>
									<td class="whitespace-nowrap">
										<span class="{{ $this->bandColor($assignment->avg_score, $assignment->respondent_count) }} text-sm font-semibold">
											{{ $this->bandFor($assignment->avg_score, $assignment->respondent_count) }}
										</span>
									</td>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('lecturer.department-report.view', [
                                                'lecturer_id' => $assignment->lecturer_id,
                                                'course_id' => $assignment->course_id,
                                                'academic_sessions_id' => $assignment->academic_sessions_id,
                                            ]) }}" wire:navigate
                                            class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                            View Report
                                        </a>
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

				{{-- MOBILE CARDS --}}
				<div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
					@foreach ($reportData as $assignment)
						<div class="p-4" wire:key="card-{{ $assignment->id }}">
							<div class="flex items-start justify-between gap-3">
								<div>
									<p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
										{{ $assignment->lecturer?->user?->name ?? 'N/A' }}
									</p>
									<p class="mt-0.5 text-xs text-gray-500 dark:text-neutral-400">
										{{ $assignment->lecturer?->staff_number ?? 'N/A' }}
									</p>
								</div>
								<span class="{{ $this->bandColor($assignment->avg_score, $assignment->respondent_count) }} shrink-0 text-xs font-semibold">
									{{ $this->bandFor($assignment->avg_score, $assignment->respondent_count) }}
								</span>
							</div>

							<p class="mt-2 text-sm text-gray-700 dark:text-neutral-300">
								{{ $assignment->course?->course_code ?? 'N/A' }} —
								{{ $assignment->course?->course_name ?? 'N/A' }}
							</p>

							<div class="mt-3 grid grid-cols-2 gap-3">
								<div>
									<p class="text-xs text-gray-400 dark:text-neutral-500">Average Score</p>
									<p class="text-sm text-gray-700 dark:text-neutral-300">
										@if ((int) $assignment->respondent_count === 0)
											—
										@else
											{{ number_format($assignment->avg_score, 2) }}/5.00
										@endif
									</p>
								</div>
								<div>
									<p class="text-xs text-gray-400 dark:text-neutral-500">Respondents</p>
									<p class="text-sm text-gray-700 dark:text-neutral-300">
										{{ $assignment->respondent_count ?? 0 }}
									</p>
								</div>
							</div>

							<div class="mt-4">
								<a href="{{ route('lecturer.department-report.view', [
									'lecturer_id' => $assignment->lecturer_id,
									'course_id' => $assignment->course_id,
									'academic_sessions_id' => $assignment->academic_sessions_id,
								]) }}" wire:navigate
									class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
									View Report
								</a>
							</div>
						</div>
					@endforeach
				</div>

				{{-- PAGINATION --}}
				<div class="border-t px-6 py-4" style="border-color: var(--skydash-row-border);">
					{{ $reportData->links() }}
				</div>

			@else
				<div class="p-8 text-center text-gray-500 dark:text-neutral-400">
					<p class="text-lg font-medium">No reports found</p>
					<p class="text-sm">No teaching assignments match your filters for this department.</p>
				</div>
			@endif
		</div>
	</div>
</div>
