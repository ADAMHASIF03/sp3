<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="flex flex-col">
      <div class="-m-1.5 overflow-x-auto">
        <div class="inline-block min-w-full p-1.5 align-middle">
          <div class="skydash-card overflow-hidden">

            {{-- Header --}}
            <div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Department</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                  All Department List in the university
                </p>
                @if ($emptyCount > 0)
                  <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                    {{ $emptyCount }} department(s) have no lecturers assigned.
                  </p>
                @endif
                @if ($noHeadCount > 0)
                  <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                    {{ $noHeadCount }} department(s) have no HOD — nobody can view or print their department report.
                  </p>
                @endif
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
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                      </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search Department..."
                      class="skydash-input skydash-input--with-icon @if ($search) skydash-input--with-clear @endif text-sm">
                    @if ($search)
                      <div class="skydash-clear" wire:click="$set('search', '')" role="button" tabindex="0" aria-label="Clear search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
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

              <div class="flex justify-end">
                @if ($search || $facultyFilter || $sortBy)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>
            </div>

            {{-- Table --}}
            <table class="skydash-table">
              <thead class="skydash-thead">
                <tr>
                  <th scope="col" class="text-left">Code</th>
                  <th scope="col" class="px-6 py-3 text-start">Department Name</th>
                  <th scope="col" class="px-6 py-3 text-start">Faculty</th>
                  <th scope="col" class="px-6 py-3 text-start">Lecturers</th>
                  <th scope="col" class="px-6 py-3 text-start">Head of Department</th>
                  <th scope="col" class="px-6 py-3 text-start">Action</th>
                </tr>
              </thead>

              <tbody class="skydash-tbody">
                @forelse ($departments as $department)
                  <tr wire:key="dept-{{ $department->department_id }}">
                    <td class="h-px w-auto whitespace-nowrap">
                      <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
                        {{ $department->code }}
                      </span>
                    </td>

                    <td class="skydash-td--wrap h-px max-w-[28rem]">
                      <span class="text-sm text-gray-800 dark:text-neutral-200">
                        {{ $department->name }}
                      </span>
                    </td>

                    <td class="skydash-td--wrap h-px max-w-[24rem]">
                      <span class="text-sm text-gray-600 dark:text-neutral-400">
                        {{ $department->faculty->faculty_name ?? '—' }}
                      </span>
                    </td>

                    <td class="skydash-td--wrap h-px max-w-[24rem] text-center">
                      @if ($department->lecturers_count > 0)
                        <span class="text-sm text-gray-800 dark:text-neutral-200">
                          {{ $department->lecturers_count }}
                        </span>
                      @else
                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800 dark:bg-amber-800/30 dark:text-amber-400">
                          None
                        </span>
                      @endif
                    </td>

                    <td class="skydash-td--wrap h-px max-w-[20rem]">
                      @if ($department->head)
                        <span class="text-sm font-medium text-gray-800 dark:text-neutral-200">
                          {{ $department->head->user?->name ?? '—' }}
                        </span>
                        <span class="block text-xs text-gray-500 dark:text-neutral-400">{{ $department->head->staff_number }}</span>
                      @else
                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600 dark:bg-neutral-700 dark:text-neutral-300">
                          Not appointed
                        </span>
                      @endif
                    </td>

                    <td class="h-px w-auto whitespace-nowrap">
                      <button type="button" wire:click="openAppoint({{ $department->department_id }})"
                        wire:loading.attr="disabled" wire:target="openAppoint({{ $department->department_id }})"
                        class="inline-flex items-center gap-x-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                        {{ $department->head ? 'Change HOD' : 'Appoint HOD' }}
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="py-8 text-center">
                      <div class="text-gray-500 dark:text-neutral-400">
                        <p class="text-lg font-medium">No departments found</p>
                        <p class="text-sm">Import departments via the Data Import section.</p>
                      </div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>

            {{-- Footer --}}
            <div class="grid gap-3 border-t border-gray-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-neutral-700">
              <p class="text-sm text-gray-600 dark:text-neutral-400">
                Showing
                <span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $departments->firstItem() ?? 0 }}</span>
                <span class="mx-1">to</span>
                <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $departments->lastItem() ?? 0 }}</span>
                <span class="mx-1">of</span>
                <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $departments->total() }}</span>
                <span class="ml-1">results</span>
              </p>
              <div class="[&_p]:!hidden">{{ $departments->links() }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  {{-- ============ APPOINT HOD MODAL ============ --}}
  @if ($appointing)
    <div class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-4"
      wire:key="appoint-modal-{{ $appointing->department_id }}"
      x-data x-on:keydown.escape.window="$wire.closeAppoint()">
      <div class="skydash-card w-full max-w-lg p-6" role="dialog" aria-modal="true" aria-labelledby="appoint-title">
        <h3 id="appoint-title" class="mb-1 text-lg font-semibold text-[var(--skydash-primary-600)]">
          Head of Department
        </h3>
        <p class="mb-4 text-sm text-gray-600 dark:text-neutral-400">
          <strong class="text-gray-800 dark:text-neutral-200">{{ $appointing->name }}</strong>
          ({{ $appointing->code }}) · {{ $appointing->faculty->faculty_name ?? '—' }}
        </p>

        <form wire:submit="saveHead" class="space-y-4">
          <div>
            <label for="headLecturerId" class="mb-1 block text-sm font-medium text-gray-700 dark:text-neutral-300">Lecturer</label>
            {{-- Deferred binding: value is only needed on submit. --}}
            <select id="headLecturerId" wire:model="headLecturerId" class="skydash-select text-sm">
              <option value="">— Choose a lecturer —</option>

              @if ($inDepartment->isNotEmpty())
                <optgroup label="In this department">
                  @foreach ($inDepartment as $l)
                    <option value="{{ $l->lecturer_id }}" @disabled($l->headedDepartment && $l->headedDepartment->department_id !== $appointing->department_id)>
                      {{ $l->user?->name ?? 'No name' }} ({{ $l->staff_number }})
                    </option>
                  @endforeach
                </optgroup>
              @endif

              @if ($elsewhere->isNotEmpty())
                <optgroup label="Other lecturers in this faculty (will be moved to this department)">
                  @foreach ($elsewhere as $l)
                    <option value="{{ $l->lecturer_id }}" @disabled($l->headedDepartment && $l->headedDepartment->department_id !== $appointing->department_id)>
                      {{ $l->user?->name ?? 'No name' }} ({{ $l->staff_number }})
                      — {{ $l->department?->name ?? 'no department' }}
                      @if ($l->headedDepartment) · HOD of {{ $l->headedDepartment->name }} @endif
                    </option>
                  @endforeach
                </optgroup>
              @endif
            </select>
            @error('headLecturerId')
              <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
          </div>

          <p class="text-xs text-gray-500 dark:text-neutral-400">
            The HOD can view and print evaluation reports for every lecturer in this department.
            A lecturer from another department is moved into this one when appointed.
          </p>

          <div class="flex flex-wrap gap-3">
            @if ($appointing->head_lecturer_id)
              <button type="button" wire:click="removeHead({{ $appointing->department_id }})"
                wire:confirm="Remove {{ $appointing->head?->user?->name }} as HOD? Their report access ends immediately."
                class="skydash-btn border border-red-200 text-red-600 hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-900/20">
                Remove HOD
              </button>
            @endif
            <div class="ml-auto flex gap-3">
              <button type="button" wire:click="closeAppoint" class="skydash-btn skydash-btn-secondary">Cancel</button>
              <button type="submit" wire:loading.attr="disabled" wire:target="saveHead"
                class="skydash-btn bg-[var(--skydash-primary-600)] text-white hover:opacity-90 disabled:opacity-50">
                Save
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  @endif
</div>
