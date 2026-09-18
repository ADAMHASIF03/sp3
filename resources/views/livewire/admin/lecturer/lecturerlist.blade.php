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
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Lecturer</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                    All Lecturer List in University.
                    @if ($activeSessions->isNotEmpty())
                    · Subject counts for
                    {{ $activeSessions->map(fn ($s) => "Sem {$s->term} {$s->academic_year}")->join(' | ') }}
                    @else
                    · No active session
                    @endif
                </p>
                @if ($orphanCount > 0)
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                        {{ $orphanCount }} lecturer(s) have no faculty — they won't appear in any faculty report.
                    </p>
                    @endif
                @if ($untaggedTeachingCount > 0)
                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                        {{ $untaggedTeachingCount }} lecturer(s) teaching this session have no department — they won't appear in any HOD report.
                        <button type="button" wire:click="$set('taggingFilter', 'untagged_teaching')" class="font-semibold underline">Show them</button>
                    </p>
                @endif
                @if ($noEmailCount > 0)
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">
                        {{ $noEmailCount }} lecturer(s) have no email address — they cannot receive a verification code, so they cannot sign in at all.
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
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Lecturer..."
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
                <select wire:model.live="departmentFilter" class="skydash-select text-sm"
                        @disabled(blank($facultyFilter))>
                    <option value="">
                    {{ blank($facultyFilter) ? 'Select faculty first' : 'All Departments' }}
                    </option>
                    @foreach ($departments as $department)
                    <option value="{{ $department->department_id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
                </div>

                <div class="w-full md:w-56">
                {{-- live: filter applies immediately, like the other toolbar selects --}}
                <select wire:model.live="taggingFilter" class="skydash-select text-sm">
                    <option value="">All tagging status</option>
                    <option value="tagged">Has department</option>
                    <option value="untagged">No department</option>
                    <option value="untagged_teaching">No department · teaching this session</option>
                </select>
                </div>

                <div class="w-full md:w-56">
                <select wire:model.live="accountFilter" class="skydash-select text-sm">
                    <option value="">All account status</option>
                    <option value="no_email">No email · cannot sign in</option>
                    <option value="not_activated">Never signed in</option>
                </select>
                </div>
              </div>

              <!-- Right Side: Clear Filters (if any active) -->
              <div class="flex justify-end">
                @if ($search || $sortBy || $facultyFilter || $departmentFilter || $taggingFilter || $accountFilter)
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
            <!-- Table -->
            <table class="skydash-table">
              <thead class="skydash-thead">
                <tr>
                  <th scope="col" class="text-left">
                    Full Name
                  </th>

                  <th scope="col" class="px-6 py-3 text-start">
                    Staff Number
                  </th>

                  <th scope="col" class="px-6 py-3 text-start">
                    Total Subject
                  </th>

                  <th scope="col" class="px-6 py-3 text-start">
                    Faculty
                </th>

                  <th scope="col" class="px-6 py-3 text-start">
                    Department
                  </th>

                  <th scope="col" class="px-6 py-3 text-start">
                    Action
                  </th>
                </tr>
              </thead>

        <tbody class="skydash-tbody">
            @forelse ($lecturers as $lecturer)
            <tr wire:key="{{ $lecturer->lecturer_id }}">
                <!-- Full Name from users table -->
                <td class="skydash-td--wrap h-px max-w-[28rem]">
                <a href="{{ route('admin.lecturer.show', $lecturer->lecturer_id) }}" wire:navigate
                    class="text-sm font-semibold text-gray-800 hover:text-[var(--skydash-primary-600)] hover:underline cursor-pointer dark:text-neutral-200">
                    {{ $lecturer->user->name ?? 'No Name' }}
                </a>

                {{-- Email is a login key now, so it belongs on the list. --}}
                @if (filled($lecturer->user?->email))
                    <div class="mt-0.5 text-xs text-gray-500 dark:text-neutral-400">
                        {{ $lecturer->user->email }}
                    </div>
                @else
                    <div class="mt-0.5 inline-flex items-center gap-1 rounded bg-red-50 px-1.5 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-300">
                        No email · cannot sign in
                    </div>
                @endif
                </td>

          <!-- Staff Number from lecturers table -->
          <td class="h-px w-auto whitespace-nowrap">
            <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
              {{ $lecturer->staff_number }}
            </span>
          </td>

          <!-- Total subjects in current semester -->
          <td class="h-px w-auto whitespace-nowrap pl-2">
            <span class="pl-10 text-sm text-gray-800 dark:text-neutral-200">
              {{ $lecturer->subjects_count ?? 0 }}
            </span>
          </td>

          <!-- Faculty -->
        <td class="h-px w-auto whitespace-nowrap">
        <span class="text-sm text-gray-800 dark:text-neutral-200">
            {{ $lecturer->faculty->faculty_name ?? '—' }}
        </span>
        </td>

          <!-- Department -->
        <td class="skydash-td--wrap h-px max-w-[16rem]">
        @if ($lecturer->department)
            <span class="text-sm text-gray-800 dark:text-neutral-200">{{ $lecturer->department->name }}</span>
            <span class="block text-xs text-gray-500 dark:text-neutral-400">
                {{ $lecturer->department_tagged_by === 'admin' ? 'by admin' : 'self-tagged' }}@if ($lecturer->headedDepartment) · HOD @endif
            </span>
        @else
            <span class="inline-flex rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800 dark:bg-amber-800/30 dark:text-amber-400">
                No department
            </span>
        @endif
        </td>

          <td class="size-px whitespace-nowrap">
            <div class="hs-dropdown [--placement:bottom-right] [--strategy:fixed] [--auto-close:inside] relative inline-block">
                <button id="hs-lecturer-dropdown-{{ $lecturer->lecturer_id }}" type="button"
                        class="hs-dropdown-toggle inline-flex justify-center items-center gap-2 rounded-lg py-1.5 px-2 text-gray-600 hover:bg-gray-100 dark:text-neutral-400 dark:hover:bg-neutral-700 focus:outline-none transition-all"
                        aria-haspopup="menu" aria-expanded="false" aria-label="Actions">
                    <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>
                    </svg>
                </button>

                <div class="hs-dropdown-menu transition-[opacity,margin] duration hs-dropdown-open:opacity-100 opacity-0 hidden min-w-56 z-50 bg-white dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 shadow-2xl rounded-lg p-2"
                    role="menu" aria-orientation="vertical"
                    aria-labelledby="hs-lecturer-dropdown-{{ $lecturer->lecturer_id }}">

                    {{-- Access group --}}
                    <div class="py-2 first:pt-0 last:pb-0">
                        <span class="block py-2 px-3 text-xs font-medium uppercase text-gray-400 dark:text-neutral-500">
                            Access
                        </span>

                        @php
                            $hasDeptAccess = (bool) $lecturer->headedDepartment;
                            $otherHead     = ! $hasDeptAccess && $lecturer->department?->head
                                ? $lecturer->department->head
                                : null;
                        @endphp
                        <button type="button"
                                wire:click="toggleDepartmentReports({{ $lecturer->lecturer_id }})"
                                @if ($otherHead)
                                    wire:confirm="{{ $lecturer->department->name }} already has an HOD ({{ $otherHead->user?->name }}). Replace them with {{ $lecturer->user?->name }}?"
                                @endif
                                @disabled(! $lecturer->department && ! $hasDeptAccess)
                                role="menuitemcheckbox"
                                aria-checked="{{ $hasDeptAccess ? 'true' : 'false' }}"
                                class="w-full flex items-center justify-between gap-x-3 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50 dark:text-neutral-300 dark:hover:bg-neutral-700 focus:outline-none">
                            <span class="flex flex-col text-left">
                                <span>Department Report Access</span>
                                <span class="text-xs {{ $hasDeptAccess ? 'text-[var(--skydash-primary-600)]' : 'text-gray-400 dark:text-neutral-500' }}">
                                    @if ($hasDeptAccess)
                                        Enabled · HOD of {{ $lecturer->headedDepartment->name }}
                                    @elseif (! $lecturer->department)
                                        Set a department first
                                    @else
                                        Disabled
                                    @endif
                                </span>
                            </span>
                            <svg class="shrink-0 size-4 text-[var(--skydash-primary-600)] {{ $hasDeptAccess ? '' : 'invisible' }}"
                                wire:loading.class="invisible" wire:target="toggleDepartmentReports({{ $lecturer->lecturer_id }})"
                                fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>

                        <button type="button"
                                wire:click="toggleFacultyReports({{ $lecturer->lecturer_id }})"
                                role="menuitemcheckbox"
                                aria-checked="{{ $lecturer->can_view_faculty_reports ? 'true' : 'false' }}"
                                class="w-full flex items-center justify-between gap-x-3 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100 dark:text-neutral-300 dark:hover:bg-neutral-700 focus:outline-none">
                            <span class="flex flex-col text-left">
                                <span>Faculty Report Access</span>
                                <span class="text-xs {{ $lecturer->can_view_faculty_reports ? 'text-[var(--skydash-primary-600)]' : 'text-gray-400 dark:text-neutral-500' }}">
                                    {{ $lecturer->can_view_faculty_reports ? 'Enabled' : 'Disabled' }}
                                </span>
                            </span>
                            <svg class="shrink-0 size-4 text-[var(--skydash-primary-600)] {{ $lecturer->can_view_faculty_reports ? '' : 'invisible' }}"
                                wire:loading.class="invisible" wire:target="toggleFacultyReports({{ $lecturer->lecturer_id }})"
                                fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                    </div>

                    {{-- Actions group --}}
                    <div class="py-2 first:pt-0 last:pb-0">
                        <span class="block py-2 px-3 text-xs font-medium uppercase text-gray-400 dark:text-neutral-500">
                            Actions
                        </span>

                        <button type="button" wire:click="openSetDepartment({{ $lecturer->lecturer_id }})"
                            class="flex w-full items-center gap-x-3 rounded-lg py-2 px-3 text-sm text-gray-800 hover:bg-gray-100 dark:text-neutral-300 dark:hover:bg-neutral-700">
                            <svg class="shrink-0 size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/>
                            </svg>
                            Set department
                        </button>

                        {{-- Trigger stays in the menu --}}
                        <label for="reset-lecturer-{{ $lecturer->lecturer_id }}"
                            class="flex w-full cursor-pointer items-center gap-x-3 rounded-lg py-2 px-3 text-sm text-gray-800 hover:bg-gray-100 dark:text-neutral-300 dark:hover:bg-neutral-700">
                            <svg class="shrink-0 size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                            Reset password
                        </label>
                    </div>
                </div>
            </div>

            {{-- Checkbox + modal OUTSIDE the dropdown --}}
            <input type="checkbox" id="reset-lecturer-{{ $lecturer->lecturer_id }}" class="delete-confirm">

            <div class="delete-confirm-modal">
                <div class="skydash-card mx-4 max-w-lg p-6">
                    <h3 class="mb-4 text-lg font-semibold text-[var(--skydash-primary-600)]">Reset Lecturer Password</h3>
                    <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                        <strong>Reset the password for this lecturer?</strong><br><br>
                        This will:<br>
                        • Clear their current password<br>
                        • Require them to set a new password on next login<br><br>
                        <strong>Name:</strong> {{ $lecturer->user->name ?? 'No Name' }}<br>
                        <strong>Staff Number:</strong> {{ $lecturer->staff_number }}<br><br>
                        <span class="text-amber-600 dark:text-amber-400">The lecturer will be locked out until they re-activate.</span>
                    </p>
                    <div class="flex gap-3">
                        <label for="reset-lecturer-{{ $lecturer->lecturer_id }}"
                            class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                            Cancel
                        </label>
                        <button wire:click="resetPassword({{ $lecturer->lecturer_id }})"
                            x-on:click="document.getElementById('reset-lecturer-{{ $lecturer->lecturer_id }}').checked = false"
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
            <td colspan="6" class="h-px w-auto whitespace-nowrap py-8 text-center">
              <div class="text-gray-500 dark:text-neutral-400">
                <svg class="mx-auto mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                  viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                  </path>
                </svg>
                <p class="text-lg font-medium">No lecturers available</p>
                <p class="text-sm">Get started by inviting your first lecturer</p>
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
                <span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">
                  {{ $lecturers->firstItem() ?? 0 }}
                </span>

                <span class="mx-1">to</span>

                <span class="font-semibold text-gray-800 dark:text-neutral-200">
                  {{ $lecturers->lastItem() ?? 0 }}
                </span>

                <span class="mx-1">of</span>

                <span class="font-semibold text-gray-800 dark:text-neutral-200">
                  {{ $lecturers->total() }}
                </span>
                <span class="ml-1">results</span>
              </p>
            </div>
            <div class="[&_p]:!hidden">
              {{ $lecturers->links() }}
            </div>
          </div>
          <!-- End Footer -->
        </div>
      </div>
    </div>
  </div>
  <!-- End Card -->
</div>
<!-- End Table Section -->
  {{-- ============ SET DEPARTMENT MODAL ============ --}}
  @if ($editing)
    <div class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-4"
      wire:key="set-dept-modal-{{ $editing->lecturer_id }}"
      x-data x-on:keydown.escape.window="$wire.closeSetDepartment()">
      <div class="skydash-card w-full max-w-md p-6" role="dialog" aria-modal="true" aria-labelledby="set-dept-title">
        <h3 id="set-dept-title" class="mb-1 text-lg font-semibold text-[var(--skydash-primary-600)]">Set Department</h3>
        <p class="mb-4 text-sm text-gray-600 dark:text-neutral-400">
          <strong class="text-gray-800 dark:text-neutral-200">{{ $editing->user?->name ?? 'No name' }}</strong>
          ({{ $editing->staff_number }}) · {{ $editing->faculty?->faculty_name ?? 'No faculty' }}
        </p>

        @if (blank($editing->faculty_id))
          <p class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
            This lecturer has no faculty, so no department can be chosen.
          </p>
          <div class="flex justify-end">
            <button type="button" wire:click="closeSetDepartment" class="skydash-btn skydash-btn-secondary">Close</button>
          </div>
        @else
          <form wire:submit="saveDepartment" class="space-y-4">
            <div>
              <label for="editDepartmentId" class="mb-1 block text-sm font-medium text-gray-700 dark:text-neutral-300">Department</label>
              {{-- Deferred binding: value is only needed on submit. --}}
              <select id="editDepartmentId" wire:model="editDepartmentId" class="skydash-select text-sm">
                <option value="">— No department —</option>
                @foreach ($editDepartments as $d)
                  <option value="{{ $d->department_id }}">{{ $d->name }} ({{ $d->code }})</option>
                @endforeach
              </select>
              @error('editDepartmentId')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
              @enderror
            </div>

            @if ($editing->headedDepartment)
              <p class="text-xs text-amber-600 dark:text-amber-400">
                HOD of {{ $editing->headedDepartment->name }} — the department cannot be changed while appointed.
              </p>
            @endif

            <p class="text-xs text-gray-500 dark:text-neutral-400">
              Affects the current session's HOD reports. Closed sessions keep the department saved when they ended.
            </p>

            <div class="flex justify-end gap-3">
              <button type="button" wire:click="closeSetDepartment" class="skydash-btn skydash-btn-secondary">Cancel</button>
              <button type="submit" wire:loading.attr="disabled" wire:target="saveDepartment"
                class="skydash-btn bg-[var(--skydash-primary-600)] text-white hover:opacity-90 disabled:opacity-50">
                Save
              </button>
            </div>
          </form>
        @endif
      </div>
    </div>
  @endif
</div>
