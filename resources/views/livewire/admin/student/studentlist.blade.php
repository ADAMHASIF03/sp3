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
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                All Students List in University.
                @if ($activeSessions->isNotEmpty())
                    · Subject counts for
                    {{ $activeSessions->map(fn ($s) => "Sem {$s->term} {$s->academic_year}")->join(' | ') }}
                @endif
                </p>
                @if ($noEmailCount > 0)
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">
                        {{ $noEmailCount }} student(s) have no email address — they cannot receive a verification code, so they cannot sign in or submit an evaluation.
                        <button type="button" wire:click="$set('accountFilter', 'no_email')" class="font-semibold underline">Show them</button>
                    </p>
                @endif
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

                <div class="w-full md:w-48">
                    <select wire:model.live="facultyFilter" class="skydash-select text-sm">
                        <option value="">All Faculties</option>
                        @foreach ($faculties as $faculty)
                        <option value="{{ $faculty->faculty_id }}">{{ $faculty->faculty_name }}</option>
                        @endforeach
                    </select>
                    </div>

                    <div class="w-full md:w-48">
                    <select wire:model.live="programmeFilter" class="skydash-select text-sm"
                            @disabled(blank($facultyFilter))>
                        <option value="">
                        {{ blank($facultyFilter) ? 'Select faculty first' : 'All Programmes' }}
                        </option>
                        @foreach ($programmes as $programme)
                        <option value="{{ $programme->programme_id }}">
                            {{ $programme->programme_code }} — {{ $programme->programme_name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full md:w-52">
                    <select wire:model.live="accountFilter" class="skydash-select text-sm">
                        <option value="">All account status</option>
                        <option value="no_email">No email · cannot sign in</option>
                        <option value="not_activated">Never signed in</option>
                    </select>
                </div>
              </div>

              <!-- Right Side: Clear Filters (if any active) -->
              <div class="flex justify-end">
                @if ($search || $programmeFilter || $facultyFilter || $accountFilter)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>


              <div class="flex justify-end">
                {{-- Trigger --}}
                <label for="reset-all-students"
                    class="inline-flex cursor-pointer items-center gap-x-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                    <svg class="shrink-0 size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    Reset all student passwords
                </label>

                <input type="checkbox" id="reset-all-students" class="delete-confirm">

                <div class="delete-confirm-modal">
                    <div class="skydash-card mx-4 max-w-lg p-6">
                        <h3 class="mb-4 text-lg font-semibold text-amber-600 dark:text-amber-400">Reset ALL Student Passwords</h3>
                        <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                            <strong>This resets every student account at once.</strong><br><br>
                            This will:<br>
                            • Clear the password for <strong>all student accounts</strong><br>
                            • Require every student to set a new password on next login<br><br>
                            <span class="text-green-600 dark:text-green-400">✓ Lecturer and admin accounts are NOT affected.</span><br><br>
                            <span class="text-amber-600 dark:text-amber-400">This is intended for the start of a new academic session and cannot be undone.</span>
                        </p>
                        <div class="flex gap-3">
                            <label for="reset-all-students"
                                class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                                Cancel
                            </label>
                            <button wire:click="resetAllStudentPasswords"
                                x-on:click="document.getElementById('reset-all-students').checked = false"
                                class="skydash-btn flex-1 bg-amber-600 text-white hover:bg-amber-700">
                                Reset All Students
                            </button>
                        </div>
                    </div>
                </div>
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
                    Programme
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
                    <td  class="skydash-td--wrap h-px max-w-[28rem]">
                        <a href="{{ route('admin.student.show', $student->student_id) }}" wire:navigate
                        class="text-sm font-semibold text-gray-800 hover:text-[var(--skydash-primary-600)] hover:underline cursor-pointer dark:text-neutral-200">
                        {{ $student->user->name ?? 'No Name' }}
                        </a>

                        {{-- Email is a login key now, so it belongs on the list. --}}
                        @if (filled($student->user?->email))
                            <div class="mt-0.5 text-xs text-gray-500 dark:text-neutral-400">
                                {{ $student->user->email }}
                            </div>
                        @else
                            <div class="mt-0.5 inline-flex items-center gap-1 rounded bg-red-50 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-300">
                                No email · cannot sign in
                            </div>
                        @endif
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
                        {{ $student->programme->programme_code ?? '—' }}
                    </span>
                    </td>

                    <td class="size-px whitespace-nowrap">
    <div class="hs-dropdown [--placement:bottom-right] [--strategy:fixed] relative inline-block">
        <button id="hs-student-dropdown-{{ $student->student_id }}" type="button"
                class="hs-dropdown-toggle inline-flex justify-center items-center gap-2 rounded-lg py-1.5 px-2 text-gray-600 hover:bg-gray-100 dark:text-neutral-400 dark:hover:bg-neutral-700 focus:outline-none transition-all"
                aria-haspopup="menu" aria-expanded="false" aria-label="Actions">
            <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>
            </svg>
        </button>

        <div class="hs-dropdown-menu transition-[opacity,margin] duration hs-dropdown-open:opacity-100 opacity-0 hidden min-w-48 z-50 bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 shadow-2xl rounded-lg p-2"
            role="menu" aria-orientation="vertical"
            aria-labelledby="hs-student-dropdown-{{ $student->student_id }}">
            <div class="py-2 first:pt-0 last:pb-0">
                <span class="block py-2 px-3 text-xs font-medium uppercase text-gray-400 dark:text-neutral-500">
                    Actions
                </span>

                {{-- Trigger stays in the dropdown --}}
                <label for="reset-student-{{ $student->student_id }}"
                    class="inline-flex cursor-pointer items-center gap-x-2 rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    <svg class="shrink-0 size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    Reset password
                </label>
            </div>
        </div>
    </div>

    {{-- Checkbox + modal live OUTSIDE the dropdown, direct children of the cell --}}
    <input type="checkbox" id="reset-student-{{ $student->student_id }}" class="delete-confirm">

    <div class="delete-confirm-modal">
        <div class="skydash-card mx-4 max-w-lg p-6">
            <h3 class="mb-4 text-lg font-semibold text-[var(--skydash-primary-600)]">Reset Student Password</h3>
            <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                <strong>Reset the password for this student?</strong><br><br>
                This will:<br>
                • Clear their current password<br>
                • Require them to set a new password on next login<br><br>
                <strong>Name:</strong> {{ $student->user->name ?? 'No Name' }}<br>
                <strong>Matric Number:</strong> {{ $student->matric_number }}<br><br>
                <span class="text-amber-600 dark:text-amber-400">The student will re-activate on their next login.</span>
            </p>
            <div class="flex gap-3">
                <label for="reset-student-{{ $student->student_id }}"
                    class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                    Cancel
                </label>
                <button wire:click="resetPassword({{ $student->student_id }})"
                    x-on:click="document.getElementById('reset-student-{{ $student->student_id }}').checked = false"
                    class="skydash-btn flex-1 bg-[var(--skydash-primary-600)] text-white hover:opacity-90">
                    Reset Password
                </button>
            </div>
        </div>
    </div>
</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="h-px w-auto whitespace-nowrap py-8 text-center">
                      <div class="text-gray-500 dark:text-neutral-400">
                        @if ($search || $programmeFilter || $facultyFilter)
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
                    @if ($search || $programmeFilter || $facultyFilter)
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
