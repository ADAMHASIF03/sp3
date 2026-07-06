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
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Report</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">All Report List in University.</p>
              </div>
            </div>

            <!-- Search and Filters Toolbar -->
            <div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-3">
                <!-- Search -->
                <div class="w-full md:w-64">
                  <div class="skydash-field-group">
                    <div class="skydash-field-icon">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                      </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Lecturer..."
                      class="skydash-input skydash-input--with-icon skydash-input--with-clear text-sm">
                    <div class="skydash-clear" wire:click="$set('search', '')" role="button" tabindex="0"
                      aria-label="Clear search">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                      </svg>
                    </div>
                  </div>
                </div>

                <!-- Sort Filter -->
                <div class="w-full md:w-40">
                  <select wire:model.live="sortBy" class="skydash-select text-sm">
                    <option value="name">Sort by Name</option>
                    <option value="term_asc">Term: Low to High</option>
                    <option value="term_desc">Term: High to Low</option>
                  </select>
                </div>

                <!-- Semester Filter -->
                <div class="w-full md:w-48">
                  <select wire:model.live="semesterFilter" class="skydash-select text-sm">
                    <option value="">All Semesters</option>
                    @foreach ($semesters as $semester)
                      <option value="{{ $semester->semester_id }}">
                        {{ $semester->academic_year }} - Sem {{ $semester->term }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <!-- Add Status Filter (place this after the semester filter) -->
                <div class="w-full md:w-48">
                  <select wire:model.live="statusFilter" class="skydash-select text-sm">
                    <option value="">All Status</option>
                    <option value="Y">Active</option>
                    <option value="N">Inactive</option>
                  </select>
                </div>

                <!-- Faculty Filter -->
                <div class="w-full md:w-40">
                  <select wire:model.live="facultyFilter" class="skydash-select text-sm">
                    <option value="">All Faculties</option>
                    @foreach ($faculties as $faculty)
                      <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <!-- Right Side: Clear Filters -->
              <div class="flex justify-end">
                <button wire:click="clearAllFilters"
                  class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                  <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                  Clear All
                </button>
              </div>
            </div>

            <!-- Table -->
            <table class="skydash-table">
              <thead class="skydash-thead">
                <tr>
                  <th scope="col" class="text-left">Lecturer Name</th>
                  <th scope="col" class="text-left">Semester Date / Term</th>
                  <th scope="col" class="text-left">Semester Status</th>
                  <th scope="col" class="text-left">View Report Evaluation</th>
                  <th scope="col" class="text-left">Action</th>
                </tr>
              </thead>

              <tbody class="skydash-tbody">
                @forelse($reportData as $assignment)
                  <tr wire:key="assignment-{{ $assignment->id }}">
                    <td class="font-medium">
                      {{ $assignment->lecturer->user->name ?? 'N/A' }}
                      <div class="text-xs text-gray-500">
                        {{ $assignment->lecturer->faculty->faculty_name ?? 'N/A' }}
                      </div>
                    </td>
                    <td>
                      {{ $assignment->semester->academic_year ?? 'N/A' }} - Semester
                      {{ $assignment->semester->term ?? 'N/A' }}
                      <div class="text-xs text-gray-500">
                        {{ \Carbon\Carbon::parse($assignment->semester->start_date)->format('M d, Y') }} -
                        {{ \Carbon\Carbon::parse($assignment->semester->end_date)->format('M d, Y') }}
                      </div>
                    </td>
                    <td>
                      @if ($assignment->semester->status === 'Y')
                        <span
                          class="inline-flex items-center gap-x-1.5 rounded-full bg-green-100 px-3 py-1.5 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-500">
                          <span class="inline-block size-1.5 rounded-full bg-green-800 dark:bg-green-500"></span>
                          Active
                        </span>
                      @else
                        <span
                          class="inline-flex items-center gap-x-1.5 rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 dark:bg-gray-800/30 dark:text-gray-500">
                          <span class="inline-block size-1.5 rounded-full bg-gray-800 dark:bg-gray-500"></span>
                          Inactive
                        </span>
                      @endif
                    </td>
                    <td>
                      <a href="/admin/report/viewreport/{{ $assignment->lecturer_id }}/{{ $assignment->subject_id }}/{{ $assignment->semester_id }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800">
                        {{ $assignment->subject->subject_name ?? 'N/A' }}
                      </a>
                    </td>
                        <td>
                            <button wire:click="exportToPdf({{ $assignment->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="exportToPdf"
                                    class="inline-flex items-center gap-x-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">

                                {{-- Show spinner when loading --}}
                                <svg wire:loading wire:target="exportToPdf"
                                    class="size-4 animate-spin"
                                    viewBox="0 0 24 24" fill="none">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>

                                {{-- Show download icon when not loading --}}
                                <svg wire:loading.remove wire:target="exportToPdf"
                                    class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>

                                {{-- Change text when loading --}}
                                <span wire:loading.remove wire:target="exportToPdf">Download</span>
                                <span wire:loading wire:target="exportToPdf">Generating PDF...</span>
                            </button>
                        </td>
                    </tr>
                @empty
                  <tr>
                    <td colspan="5" class="py-8 text-center text-gray-500">
                      No teaching assignments found.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>

            <!-- Footer -->
            <div class="grid gap-3 border-t border-gray-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-neutral-700">
              <div>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                  @if ($reportData->total() > 0)
                    Showing
                    <span
                      class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->firstItem() }}</span>
                    <span class="mx-1">to</span>
                    <span
                      class="font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->lastItem() }}</span>
                    <span class="mx-1">of</span>
                    <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $reportData->total() }}</span>
                    <span class="ml-1">results</span>
                  @else
                    No results to display
                  @endif
                </p>
              </div>
              <div class="[&_p]:!hidden">
                {{ $reportData->links() }}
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
</div>
