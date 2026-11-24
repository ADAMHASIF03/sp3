<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Department. Flux free components + PowerGrid (DepartmentTable). --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Department</flux:heading>
      <flux:text class="mt-1">All departments in the university.</flux:text>
    </div>

    {{-- Stat cards. "Show these" filters the table below to exactly the
         departments counted (see DepartmentTable::QUICK_FILTERS). Counts come
         from DepartmentList::render(), so they update after an HOD is appointed.
         Red = blocks the department report; amber = data gap. --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
      <x-stat-card :tone="$noHeadCount > 0 ? 'danger' : 'success'" label="No HOD appointed">
        <x-slot:icon>
          @if ($noHeadCount > 0)
            <flux:icon.user-minus variant="mini" class="size-4" />
          @else
            <flux:icon.check-circle variant="mini" class="size-4" />
          @endif
        </x-slot:icon>
        {{ $noHeadCount }}
        <x-slot:hint>{{ $noHeadCount > 0 ? 'Department report can\'t be printed' : 'Every department has an HOD' }}</x-slot:hint>
        @if ($noHeadCount > 0)
          <x-slot:action>
            {{-- Client-side event: DepartmentTable::applyQuickFilter() whitelists the key. --}}
            <flux:button size="sm" variant="outline" icon:trailing="arrow-down"
              wire:click="$dispatch('department-quick-filter', { filter: 'no-hod' })">
              Show these
            </flux:button>
          </x-slot:action>
        @endif
      </x-stat-card>

      <x-stat-card :tone="$emptyCount > 0 ? 'warning' : 'success'" label="No lecturers tagged">
        <x-slot:icon>
          @if ($emptyCount > 0)
            <flux:icon.users variant="mini" class="size-4" />
          @else
            <flux:icon.check-circle variant="mini" class="size-4" />
          @endif
        </x-slot:icon>
        {{ $emptyCount }}
        <x-slot:hint>{{ $emptyCount > 0 ? 'Not in any department report' : 'Every department has lecturers' }}</x-slot:hint>
        @if ($emptyCount > 0)
          <x-slot:action>
            {{-- Client-side event: DepartmentTable::applyQuickFilter() whitelists the key. --}}
            <flux:button size="sm" variant="outline" icon:trailing="arrow-down"
              wire:click="$dispatch('department-quick-filter', { filter: 'no-lecturers' })">
              Show these
            </flux:button>
          </x-slot:action>
        @endif
      </x-stat-card>
    </div>

    {{-- DepartmentTable (PowerGrid) renders its own card, search, filters and
         pagination. Its "Appoint HOD" button dispatches `department-appoint`,
         handled by DepartmentList::openAppoint(). No overflow-hidden wrapper:
         it would clip PowerGrid's popovers. The @if keeps a non-admin render
         from mounting the table — the table also checks admin on every request. --}}
    @if (auth()->user()?->isAdmin())
      <livewire:admin.department.department-table />
    @endif
  </div>

  {{-- ============ APPOINT HOD MODAL ============
       Opened by openAppoint() ($this->modal('appoint-hod')->show()). Closing it
       any way (Esc, X, Cancel, outside click) runs closeAppoint(). --}}
  <flux:modal name="appoint-hod" class="w-full max-w-lg" wire:close="closeAppoint">
    @if ($appointing)
      <form wire:submit="saveHead" class="space-y-5" wire:key="appoint-{{ $appointing->department_id }}">
        <div>
          <flux:heading size="lg">Head of Department</flux:heading>
          <flux:text class="mt-1">
            <strong class="text-zinc-800 dark:text-white">{{ $appointing->name }}</strong>
            ({{ $appointing->code }}) · {{ $appointing->faculty->faculty_name ?? '—' }}
          </flux:text>
        </div>

        {{-- Deferred binding: the value is only needed on submit.
             Native options inside flux:select so the groups and disabled rows work. --}}
        <flux:select wire:model="headLecturerId" label="Lecturer">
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
        </flux:select>

        <flux:text class="text-xs">
          The HOD can view and print evaluation reports for every lecturer in this department.
          A lecturer from another department is moved into this one when appointed.
        </flux:text>

        <div class="flex flex-wrap gap-2">
          @if ($appointing->head_lecturer_id)
            <flux:button variant="danger" icon="user-minus"
              wire:click="removeHead({{ $appointing->department_id }})"
              wire:confirm="Remove {{ $appointing->head?->user?->name }} as HOD? Their report access ends immediately.">
              Remove HOD
            </flux:button>
          @endif
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button type="submit" variant="primary">Save</flux:button>
        </div>
      </form>
    @endif
  </flux:modal>
</div>
