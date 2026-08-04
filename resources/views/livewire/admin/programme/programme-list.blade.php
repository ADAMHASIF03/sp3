<div>
  <!-- Table Section -->
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="flex flex-col">
      <div class="-m-1.5 overflow-x-auto">
        <div class="inline-block min-w-full p-1.5 align-middle">
          <div class="skydash-card overflow-hidden">

            <!-- Header -->
            <div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Programmes</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">All programmes offered in the university.</p>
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
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search programmes..."
                      class="skydash-input skydash-input--with-icon @if ($search) skydash-input--with-clear @endif text-sm">
                    @if ($search)
                      <div class="skydash-clear" wire:click="$set('search', '')" role="button" tabindex="0"
                        aria-label="Clear search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </div>
                    @endif
                  </div>
                </div>

                <!-- Filter by Faculty -->
                <div class="w-full md:w-48">
                  <select wire:model.live="facultyFilter" class="skydash-select text-sm">
                    <option value="">All Faculties</option>
                    @foreach ($faculties as $faculty)
                      <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Filter by Programme Type -->
                <div class="w-full md:w-48">
                  <select wire:model.live="programmeTypeFilter" class="skydash-select text-sm">
                    <option value="">All Types</option>
                    @foreach ($programmeTypes as $type)
                      <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Filter by Level -->
                <div class="w-full md:w-40">
                <select wire:model.live="levelFilter" class="skydash-select text-sm">
                    <option value="">All Levels</option>
                    @foreach ($levels as $level)
                    <option value="{{ $level }}">{{ $level }}</option>
                    @endforeach
                </select>
                </div>

                <!-- Sort by Name -->
                <div class="w-full md:w-40">
                  <select wire:model.live="sortBy" class="skydash-select text-sm">
                    <option value="">Default Sort</option>
                    <option value="name_asc">Name: A to Z</option>
                    <option value="name_desc">Name: Z to A</option>
                  </select>
                </div>
              </div>

              <!-- Clear Filters -->
              <div class="flex justify-end">
                @if ($search || $facultyFilter || $programmeTypeFilter || $levelFilter || $sortBy)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>
            </div>

            <!-- Desktop table (md and up) -->
            <div class="hidden md:block">
              <table class="skydash-table">
                <thead class="skydash-thead">
                  <tr>
                    <th scope="col" class="text-left">Programme Name</th>
                    <th scope="col" class="text-left">Code</th>
                    <th scope="col" class="text-left">Level</th>
                    <th scope="col" class="text-left">Faculty</th>
                    <th scope="col" class="text-left">Courses</th>
                    </tr>
                </thead>
                <tbody class="skydash-tbody">
                  @forelse ($programmes as $programme)
                    <tr wire:key="programme-row-{{ $programme->programme_id }}">
                      <td class="skydash-td--wrap h-px max-w-[28rem]">
                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200"
                                title="{{ $programme->programme_name }}">
                            {{ $programme->programme_name }}
                        </span>
                        </td>
                      <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $programme->programme_code }}</span>
                      </td>
                      <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm text-gray-800 dark:text-neutral-200">{{ $programme->level ?? '—' }}</span>
                    </td>
                      <td class="skydash-td--wrap h-px max-w-[28rem]">
                        <span class="block text-sm text-gray-800 dark:text-neutral-200"
                              title="{{ $programme->faculty->faculty_name ?? '' }}">
                          {{ $programme->faculty->faculty_name ?? '—' }}
                        </span>
                      </td>
                      <td class="h-px w-auto whitespace-nowrap text-center">
                        <span class="text-sm text-gray-800 dark:text-neutral-200">{{ $programme->courses_count }}</span>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="py-8 text-center">
                        <div class="text-gray-500 dark:text-neutral-400">
                          <p class="text-sm">No programmes found</p>
                          @if ($search || $facultyFilter || $programmeTypeFilter)
                            <p class="mt-1 text-xs text-gray-400">Try adjusting your search or filters</p>
                          @endif
                        </div>
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <!-- Mobile cards (below md) -->
            <div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
              @forelse ($programmes as $programme)
                <div wire:key="programme-card-{{ $programme->programme_id }}" class="px-6 py-4">
                  <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $programme->programme_name }}</p>
                    <span class="shrink-0 rounded-md bg-[var(--skydash-primary-600)]/15 px-2 py-0.5 text-xs font-medium text-[var(--skydash-primary-600)] dark:text-neutral-200">
                      {{ $programme->programme_code }}
                    </span>
                  </div>

                  <dl class="mt-3 space-y-1.5">
                    <div class="flex gap-2 text-xs">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-neutral-400">Level</dt>
                    <dd class="text-gray-800 dark:text-neutral-200">{{ $programme->level ?? '—' }}</dd>
                    </div>
                    <div class="flex gap-2 text-xs">
                    <dt class="w-20 shrink-0 text-gray-500 dark:text-neutral-400">Session Group</dt>
                    <dd class="text-gray-800 dark:text-neutral-200">{{ $programme->programmeType->name ?? '—' }}</dd>
                    </div>
                  </dl>

                  <div class="mt-3 flex gap-4 text-xs text-gray-500 dark:text-neutral-400">
                    <span>{{ $programme->courses_count }} course(s)</span>
                  </div>
                </div>
              @empty
                <div class="px-6 py-8 text-center text-gray-500 dark:text-neutral-400">
                  <p class="text-sm">No programmes found</p>
                  @if ($search || $facultyFilter || $programmeTypeFilter)
                    <p class="mt-1 text-xs text-gray-400">Try adjusting your search or filters</p>
                  @endif
                </div>
              @endforelse
            </div>

            <!-- Footer -->
            <div class="grid gap-3 border-t border-gray-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-neutral-700">
              <div>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                  @if ($programmes->total() > 0)
                    Showing
                    <span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $programmes->firstItem() }}</span>
                    <span class="mx-1">to</span>
                    <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $programmes->lastItem() }}</span>
                    <span class="mx-1">of</span>
                    <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $programmes->total() }}</span>
                    <span class="ml-1">results</span>
                    @if ($search)
                      <span class="text-gray-500">for "{{ $search }}"</span>
                    @endif
                  @else
                    No results to display
                  @endif
                </p>
              </div>
              <div class="[&_p]:!hidden">
                {{ $programmes->links() }}
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>
