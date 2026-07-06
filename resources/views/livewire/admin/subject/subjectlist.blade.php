<div>
  <!-- Table Section -->
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <!-- Card -->
    <div class="flex flex-col">
      <div class="-m-1.5 overflow-x-auto">
        <div class="inline-block min-w-full p-1.5 align-middle">
          <div class="skydash-card overflow-hidden">
            <!-- Header -->
            <div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Subject</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">All Subject List in University.</p>
              </div>
            </div>
            <!-- End Header -->

            <div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <!-- Left Side: Search and Filters -->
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
                    <input type="text" wire:model.live.debounce.500ms="search" placeholder="Search Subjects..."
                      class="skydash-input skydash-input--with-icon">
                    @if ($search)
                      <div class="skydash-clear" wire:click="$set('search', '')" role="button">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </div>
                    @endif
                  </div>
                </div>

                <!-- Filter by Course -->
                <div class="w-full md:w-48">
                  <select wire:model.live="courseFilter" class="skydash-select text-sm">
                    <option value="">All Courses</option>
                    @foreach ($courses as $course)
                      <option value="{{ $course->courses_id }}">{{ $course->courses_name }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Filter Ascending and Descending -->
                <div class="w-full md:w-40">
                  <select wire:model.live="sortBy" class="skydash-select text-sm">
                    <option value="">Default Sort</option>
                    <option value="name_asc">Name: A to Z</option>
                    <option value="name_desc">Name: Z to A</option>
                    <option value="code_asc">Code: A to Z</option>
                    <option value="code_desc">Code: Z to A</option>
                  </select>
                </div>
              </div>

              <!-- Right Side: Clear Filters (if any active) -->
              <div class="flex justify-end">
                @if ($search || $courseFilter || $sortBy)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>
              <div>
                <div class="inline-flex gap-x-2">
                  <a class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90"
                    href="/admin/subject/Addsubject">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M5 12h14" />
                      <path d="M12 5v14" />
                    </svg>
                    Add Subject
                  </a>
                </div>
              </div>
            </div>

            <!-- Table -->
            <table class="skydash-table">
              <thead class="skydash-thead">
                <tr>
                  <th scope="col" class="text-left">Subject Name</th>
                  <th scope="col" class="text-left">Subject Code</th>
                  <th scope="col" class="text-left">Courses Name</th>
                  <th scope="col" class="text-left">Action</th>
                </tr>
              </thead>

              <tbody class="skydash-tbody">
                @forelse ($subjects as $subject)
                  <tr wire:key="{{ $subject->id }}">
                    <td class="h-px w-auto whitespace-nowrap">
                      <span
                        class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $subject->subject_name }}</span>
                    </td>
                    <td class="h-px w-auto whitespace-nowrap">
                      <span
                        class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $subject->subject_code }}</span>
                    </td>
                    <td class="h-px w-auto whitespace-nowrap">
                      <span
                        class="text-sm text-gray-800 dark:text-neutral-200">{{ $subject->course->courses_name ?? 'No Course' }}</span>
                    </td>

                    <td class="h-px w-auto whitespace-nowrap">
                      <div class="flex gap-2">
                        {{-- Edit (blue) --}}
                        <a href="/admin/subject/editsubject/{{ $subject->subject_id }}"
                          class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">
                          <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 7.125L16.862 4.487" />
                          </svg>
                          Edit
                        </a>

                        @php
                          // Calculate dependencies for each subject
                          $teachingCount = \App\Models\Teaching_Assigment::where(
                              'subject_id',
                              $subject->subject_id,
                          )->count();
                          $enrollmentCount = \App\Models\Subject_Enrollment::where(
                              'subject_id',
                              $subject->subject_id,
                          )->count();
                          $canDelete = $teachingCount === 0 && $enrollmentCount === 0;
                        @endphp

                        @if ($canDelete)
                          {{-- IMPORTANT: Wrap both button and tooltip in group relative container --}}
                          <div class="group relative">
                            <button wire:click="delete({{ $subject->subject_id }})"
                              class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">
                              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor" class="size-4">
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
                                  <svg class="mx-auto mb-1 h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M5 13l4 4L19 7"></path>
                                  </svg>
                                  Safe to Delete
                                </div>
                                <div class="space-y-1 text-left">
                                  <div class="text-gray-200">This subject has no dependencies:</div>
                                  <div class="text-green-300">• No teaching assignments</div>
                                  <div class="text-green-300">• No student enrollments</div>
                                  <div class="mt-2 border-t border-green-700 pt-2 text-gray-300">
                                    Click to delete this subject safely
                                  </div>
                                </div>
                              </div>
                              {{-- Tooltip arrow --}}
                              <div
                                class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-green-900">
                              </div>
                            </div>
                          </div>
                        @else
                          <div class="group relative">
                            <button disabled
                              class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg bg-gray-400 px-3 py-1.5 text-sm font-medium text-gray-200">
                              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5" stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                  d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                              </svg>
                              Delete
                            </button>

                            {{-- Cannot Delete Tooltip - Warning Theme --}}
                            <div
                              class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-80 -translate-x-1/2 transform rounded-lg bg-gray-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
                              <div class="text-center">
                                <div class="mb-2 font-semibold text-yellow-300">
                                  {{-- Warning icon --}}
                                  <svg class="mx-auto mb-1 h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z">
                                    </path>
                                  </svg>
                                  Cannot Delete Subject
                                </div>
                                <div class="space-y-1 text-left">
                                  <div class="text-gray-200">This Subject has dependencies:</div>
                                  @if ($teachingCount > 0)
                                    <div class="text-red-300">• {{ $teachingCount }} active teaching assignment(s)
                                    </div>
                                  @endif
                                  @if ($enrollmentCount > 0)
                                    <div class="text-red-300">• {{ $enrollmentCount }} student enrollment(s)</div>
                                  @endif
                                  <div class="mt-2 border-t border-gray-600 pt-2 text-gray-300">
                                    Remove or reassign these items first
                                  </div>
                                </div>
                              </div>
                              {{-- Tooltip arrow --}}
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
                        <p class="text-lg font-medium">No subjects available</p>
                        <p class="text-sm">Get started by adding your first subject</p>
                      </div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
            <!-- End Table -->

            <!-- Footer -->
            <div
              class="grid gap-3 border-t border-gray-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-neutral-700">
              <div>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                  Showing
                  <span
                    class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $subjects->firstItem() ?? 0 }}</span>
                  <span class="mx-1">to</span>
                  <span
                    class="font-semibold text-gray-800 dark:text-neutral-200">{{ $subjects->lastItem() ?? 0 }}</span>
                  <span class="mx-1">of</span>
                  <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $subjects->total() }}</span>
                  <span class="ml-1">results</span>
                </p>
              </div>
              <div class="[&_p]:!hidden">
                {{ $subjects->links() }}
              </div>
            </div>
            <!-- End Footer -->
          </div>
        </div>
      </div>
    </div>
    <!-- End Card -->
  </div>
</div>
