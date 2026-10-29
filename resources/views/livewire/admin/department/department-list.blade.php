<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- Header --}}
    <div class="mb-4">
      <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Department</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">All departments in the university</p>
    </div>

    {{-- Stat cards. "Show these" filters the table below to exactly the
         departments counted (see DepartmentTable::QUICK_FILTERS). Counts come
         from DepartmentList::render(), so they update after an HOD is appointed.
         Red = blocks the department report; amber = data gap. --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
      @php($count = $noHeadCount)
      <div class="flex flex-col rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white p-5 shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]">
        <div class="flex items-center gap-2 text-sm font-medium {{ $count > 0 ? 'text-danger' : 'text-success' }}">
          <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $count > 0 ? 'bg-danger-tint' : 'bg-success-tint' }}">
            @if ($count > 0)
              <flux:icon.user-minus variant="mini" class="size-4" />
            @else
              <flux:icon.check-circle variant="mini" class="size-4" />
            @endif
          </span>
          No HOD appointed
        </div>
        <p class="mt-3 text-3xl font-semibold tabular-nums text-[var(--color-ink)]">{{ $count }}</p>
        <p class="mt-1 text-xs text-[var(--color-muted)]">{{ $count > 0 ? 'Department report can\'t be printed' : 'Every department has an HOD' }}</p>
        @if ($count > 0)
          {{-- Client-side event: DepartmentTable::applyQuickFilter() whitelists the key. --}}
          <button type="button"
            wire:click="$dispatch('department-quick-filter', { filter: 'no-hod' })"
            class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-lg border border-brand-800 px-3 py-1.5 text-sm font-medium text-brand-800 transition hover:bg-brand-800 hover:text-white dark:border-brand-300 dark:text-brand-300 dark:hover:bg-brand-300 dark:hover:text-brand-900">
            Show these
            <flux:icon.arrow-down variant="micro" class="size-3.5" />
          </button>
        @endif
      </div>

      @php($count = $emptyCount)
      <div class="flex flex-col rounded-2xl border border-[oklch(0.90_0.01_250)] bg-white p-5 shadow-[0_8px_28px_oklch(0.30_0.07_250/0.08)] dark:border-white/10 dark:bg-[#0f172a]">
        <div class="flex items-center gap-2 text-sm font-medium {{ $count > 0 ? 'text-warning' : 'text-success' }}">
          <span class="inline-flex size-8 items-center justify-center rounded-lg {{ $count > 0 ? 'bg-warning-tint' : 'bg-success-tint' }}">
            @if ($count > 0)
              <flux:icon.users variant="mini" class="size-4" />
            @else
              <flux:icon.check-circle variant="mini" class="size-4" />
            @endif
          </span>
          No lecturers tagged
        </div>
        <p class="mt-3 text-3xl font-semibold tabular-nums text-[var(--color-ink)]">{{ $count }}</p>
        <p class="mt-1 text-xs text-[var(--color-muted)]">{{ $count > 0 ? 'Not in any department report' : 'Every department has lecturers' }}</p>
        @if ($count > 0)
          {{-- Client-side event: DepartmentTable::applyQuickFilter() whitelists the key. --}}
          <button type="button"
            wire:click="$dispatch('department-quick-filter', { filter: 'no-lecturers' })"
            class="mt-4 inline-flex w-fit items-center gap-1.5 rounded-lg border border-brand-800 px-3 py-1.5 text-sm font-medium text-brand-800 transition hover:bg-brand-800 hover:text-white dark:border-brand-300 dark:text-brand-300 dark:hover:bg-brand-300 dark:hover:text-brand-900">
            Show these
            <flux:icon.arrow-down variant="micro" class="size-3.5" />
          </button>
        @endif
      </div>
    </div>

    {{-- Table (PowerGrid trial). DepartmentTable renders its own card, search,
         filters, column toggle, row selection, export and pagination. Its
         "Appoint HOD" button dispatches `department-appoint`, handled by
         DepartmentList::openAppoint(). No overflow-hidden wrapper here: it would
         clip the filter and column-toggle popovers (PowerGrid scrolls the table
         itself). The @if keeps a non-admin render from mounting the table — the
         table also checks admin on every request. --}}
    @if (auth()->user()?->isAdmin())
      <livewire:admin.department.department-table />
    @endif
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
