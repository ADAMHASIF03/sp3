<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Lecturers. Flux free components + PowerGrid only. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Lecturers</flux:heading>
      <flux:text class="mt-1">
        Every lecturer in the university. Use the tabs to find who still needs a department, an email or a first sign-in.
      </flux:text>
      <flux:text class="mt-1 text-xs">
        @if ($activeSessions->isNotEmpty())
          Subjects are counted for {{ $activeSessions->map(fn ($s) => "Semester {$s->term} {$s->academic_year}")->unique()->join(' · ') }}.
        @else
          No session is active, so subject counts are zero.
        @endif
      </flux:text>
    </div>

    {{-- Search, tabs, faculty / department filters, sorting, column toggle and
         pagination live in LecturerTable. Its Actions menu dispatches events
         to this page. The route is admin-only; the check here keeps a
         non-admin from ever mounting the table. --}}
    @if ($isAdmin)
      <livewire:admin.lecturer.lecturer-table />
    @endif
  </div>

  {{-- ======================================================= Set department --}}
  <flux:modal name="set-department" class="w-full max-w-md" wire:close="closeSetDepartment">
    @if ($editing)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Set department</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $editing->user?->name ?? 'No name' }}</strong>
            ({{ $editing->staff_number }}) · {{ $editing->faculty?->faculty_name ?? 'No faculty' }}
          </flux:text>
        </div>

        @if (blank($editing->faculty_id))
          <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.text>This lecturer has no faculty, so no department can be chosen.</flux:callout.text>
          </flux:callout>

          <div class="flex">
            <flux:spacer />
            <flux:modal.close>
              <flux:button variant="ghost">Close</flux:button>
            </flux:modal.close>
          </div>
        @else
          <form wire:submit="saveDepartment" class="space-y-5">
            <flux:field>
              <flux:label>Department</flux:label>
              {{-- Deferred binding: the value is only needed on submit. --}}
              <flux:select wire:model="editDepartmentId">
                <flux:select.option value="">No department</flux:select.option>
                @foreach ($editDepartments as $d)
                  <flux:select.option value="{{ $d->department_id }}">{{ $d->name }} ({{ $d->code }})</flux:select.option>
                @endforeach
              </flux:select>
              <flux:error name="editDepartmentId" />
            </flux:field>

            @if ($editing->headedDepartment)
              <flux:callout variant="secondary" icon="information-circle">
                <flux:callout.text>
                  HOD of {{ $editing->headedDepartment->name }}: the department cannot be changed while appointed.
                </flux:callout.text>
              </flux:callout>
            @endif

            <flux:text class="text-xs">
              Affects the current session's HOD reports. Closed sessions keep the department saved when they ended.
            </flux:text>

            <div class="flex gap-2">
              <flux:spacer />
              <flux:modal.close>
                <flux:button variant="ghost">Cancel</flux:button>
              </flux:modal.close>
              <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
          </form>
        @endif
      </div>
    @endif
  </flux:modal>

  {{-- ======================================================= Reset password --}}
  <flux:modal name="reset-password" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Reset password?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->user?->name ?? 'No name' }}</strong> · staff no. {{ $selected->staff_number }}
          </flux:text>
        </div>

        <flux:text>
          Their current password is cleared and any sign-in code already sent stops working.
          At their next sign-in they verify by email and choose a new password.
        </flux:text>

        @if (blank($selected->user?->email))
          <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.heading>This lecturer has no email address</flux:callout.heading>
            <flux:callout.text>They will not be able to sign in at all until an email is set.</flux:callout.text>
          </flux:callout>
        @endif

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="danger" wire:click="resetSelectedPassword">Reset password</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>

  {{-- ======================================================= Replace HOD --}}
  <flux:modal name="replace-hod" class="w-full max-w-md">
    @if ($selected && $selected->department)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Replace the HOD of {{ $selected->department->name }}?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->department->head?->user?->name ?? 'Another lecturer' }}</strong>
            is HOD now. A department has one HOD, so giving
            <strong>{{ $selected->user?->name ?? 'this lecturer' }}</strong>
            department report access removes theirs.
          </flux:text>
        </div>

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="primary" wire:click="confirmDepartmentReports">Replace HOD</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>
</div>
