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
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Students</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">All Students List in University.</p>
              </div>
            </div>
            <!-- End Header -->

            <!-- Search and Filters Toolbar -->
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
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Students..."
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

                <!-- Filter Ascending and Descending -->
                <div class="w-full md:w-40">
                  <select wire:model.live="sortBy" class="skydash-select text-sm">
                    <option value="name">Sort by Name</option>
                    <option value="name_asc">Name: A to Z</option>
                    <option value="name_desc">Name: Z to A</option>
                    <option value="matric_asc">Matric: Low to High</option>
                    <option value="matric_desc">Matric: High to Low</option>
                  </select>
                </div>
              </div>

              <!-- Right Side: Clear Filters (if any active) -->
              <div class="flex justify-end">
                @if ($search || $sortBy)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>


              <div class="inline-flex gap-x-2">
                <a class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90"
                  href="/admin/student/addstudent">
                  <!-- plus icon -->
                  <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                  </svg>
                  Invite Student
                </a>
              </div>
            </div>
            <!-- End Search and Filters Toolbar -->

            <!-- Table -->
            <table class="skydash-table">
              <thead class="skydash-thead">
                <tr>
                  <th scope="col" class="text-left">
                    Student Name
                  </th>
                  <th scope="col" class="text-left">
                    Matric Number
                  </th>
                  <th scope="col" class="text-left">
                    Total Subject
                  </th>
                  <th scope="col" class="text-left">
                    Current Semester
                  </th>
                  <th scope="col" class="text-left">
                    Action
                  </th>
                </tr>
              </thead>

              <tbody class="skydash-tbody">
                @forelse ($students as $student)
                  <tr wire:key="student-{{ $student->student_id }}">
                    <!-- Student Name -->
                    <td class="h-px w-auto whitespace-nowrap">
                      <div class="group relative">
                        <span class="cursor-help text-sm font-semibold text-gray-800 dark:text-neutral-200">
                          {{ $student->user->name ?? 'No Name' }}
                        </span>

                        <!-- Enrolled Subjects Tooltip -->
                        <div
                          class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-auto min-w-48 max-w-sm -translate-x-1/2 transform whitespace-normal break-words rounded-lg bg-[var(--skydash-primary-600)] px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
                          <div class="text-center">
                            <div class="mb-2 font-semibold text-white">Enrolled Subjects</div>
                            <div class="space-y-1 text-left">
                              @php
                                $enrolledSubjects = $this->getEnrolledSubjects($student->student_id);
                              @endphp

                              @if ($enrolledSubjects->count() > 0)
                                @foreach ($enrolledSubjects as $subject)
                                  <div class="leading-relaxed text-gray-100">• {{ $subject->subject_name }}
                                    ({{ $subject->subject_code }})
                                  </div>
                                @endforeach
                              @else
                                <div class="italic text-gray-200">No subjects enrolled</div>
                              @endif
                            </div>
                          </div>
                          <!-- Tooltip arrow -->
                          <div
                            class="absolute left-1/2 top-full -translate-x-1/2 transform border-4 border-transparent border-t-[var(--skydash-primary-600)]">
                          </div>
                        </div>
                      </div>
                    </td>
                    </td>

                    <!-- Matric Number -->
                    <td class="h-px w-auto whitespace-nowrap">
                      <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
                        {{ $student->matric_number ?? 'No Matric Number' }}
                      </span>
                    </td>

                    <!-- Total subjects in current semester -->
                    <td class="h-px w-auto whitespace-nowrap pl-2">
                      <span class="pl-10 text-sm text-gray-800 dark:text-neutral-200">
                        {{ $student->subjects_count ?? 0 }}
                      </span>
                    </td>

                    <!-- Current semester name/term -->
                    <td class="h-px w-auto whitespace-nowrap">
                      <span class="text-sm text-gray-800 dark:text-neutral-200">
                        Term {{ $currentSemester->term ?? '' }} Year {{ $currentSemester->academic_year ?? '' }}
                      </span>
                    </td>

                    <td class="space-x-2 whitespace-nowrap">
                      <div class="flex gap-2">
                        {{-- Edit (blue) --}}
                        <a href="/admin/student/editstudent/{{ $student->student_id }}"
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
                          // Calculate dependencies for each lecturer
                          $enrollmentCount = \App\Models\Subject_Enrollment::where(
                              'student_id',
                              $student->student_id,
                          )->count();

                          // Count unique students who have evaluated this lecturer
                          $evaluationCount = \App\Models\Evaluate::where('student_id', $student->student_id)
                              ->distinct('subject_id')
                              ->count('student_id');

                          $canDelete = $enrollmentCount === 0 && $evaluationCount === 0;
                        @endphp

                        {{-- Delete (red) --}}
                        @if ($canDelete)
                          <button wire:click="confirmDelete({{ $student->student_id }})"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                              stroke-width="1.5" stroke="currentColor" class="size-4">
                              <path stroke-linecap="round" stroke-linejoin="round"
                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                            Delete
                          </button>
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

                            <!-- Rich Tooltip with Dependencies Details -->
                            <div
                              class="invisible absolute bottom-full left-1/2 z-20 mb-2 w-80 -translate-x-1/2 transform rounded-lg bg-gray-900 px-4 py-3 text-xs text-white opacity-0 shadow-lg transition-all duration-300 group-hover:visible group-hover:opacity-100">
                              <div class="text-center">
                                <div class="mb-2 font-semibold text-yellow-300">Cannot Delete Student </div>
                                <div class="space-y-1 text-left">
                                  <div class="text-gray-200">This Student has dependencies:</div>

                                  @if ($enrollmentCount > 0)
                                    <div class="text-green-300">• {{ $enrollmentCount }} active subject enrollment(s)
                                    </div>
                                  @endif

                                  @if ($evaluationCount > 0)
                                    <div class="text-blue-300">• Submitted {{ $evaluationCount }} lecturer
                                      evaluation(s)</div>
                                  @endif

                                  @if ($evaluationCount > 0)
                                    <div class="mt-2 border-t border-gray-600 pt-2 text-center">
                                      <div class="font-medium text-red-300">⚠️ Data Loss Warning</div>
                                      <div class="mt-1 text-gray-300">Deleting will permanently remove all <br>
                                        evaluation responses</div>
                                    </div>
                                  @endif

                                  <div class="mt-2 pt-2 text-center text-gray-300">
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
                    <td colspan="5" class="h-px w-auto whitespace-nowrap py-8 text-center">
                      <div class="text-gray-500 dark:text-neutral-400">
                        @if ($search || $courseFilter || $facultyFilter)
                          <svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                          </svg>
                          <p class="text-lg font-medium">No students found</p>
                          <p class="text-sm">Try adjusting your search criteria or filters</p>
                        @else
                          <svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z">
                            </path>
                          </svg>
                          <p class="text-lg font-medium">No students available</p>
                          <p class="text-sm">Get started by inviting your first student</p>
                        @endif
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
                  @if ($students->total() > 0)
                    Showing
                    <span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">
                      {{ $students->firstItem() }}
                    </span>

                    <span class="mx-1">to</span>

                    <span class="font-semibold text-gray-800 dark:text-neutral-200">
                      {{ $students->lastItem() }}
                    </span>

                    <span class="mx-1">of</span>

                    <span class="font-semibold text-gray-800 dark:text-neutral-200">
                      {{ $students->total() }}
                    </span>
                    <span class="ml-1">results</span>
                    @if ($search || $courseFilter || $facultyFilter)
                      <span class="text-gray-500">
                        @if ($search)
                          for "{{ $search }}"
                        @endif
                      </span>
                    @endif
                  @else
                    No results to display
                  @endif
                </p>
              </div>

              <div class="[&_p]:!hidden">
                {{ $students->links() }}
              </div>
              <!-- End Footer -->
            </div>
          </div>
        </div>
      </div>
      <!-- End Card -->
    </div>
    <!-- End Table Section -->
  </div>
