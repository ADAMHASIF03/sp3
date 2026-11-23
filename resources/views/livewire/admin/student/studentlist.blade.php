<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Students. Flux free components + PowerGrid only. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Students</flux:heading>
      <flux:text class="mt-1">
        Every student account. Use the tabs to find who cannot evaluate yet: no subjects this session, no email, or never signed in.
      </flux:text>
      <div class="mt-2 flex flex-wrap items-center gap-1.5">
        @forelse ($activeSessions as $s)
          <flux:badge size="sm" color="zinc">
            Semester {{ $s->term }} · {{ $s->academic_year }}{{ $s->programmeType ? ' · ' . $s->programmeType->name : '' }}
          </flux:badge>
        @empty
          <flux:text class="text-xs">No session is active, so subject counts are zero.</flux:text>
        @endforelse
      </div>
    </div>

    {{-- Search, tabs, faculty / programme filters, sorting, column toggle and
         pagination live in StudentTable. Its Actions menu dispatches events
         to this page. The route is admin-only; the check here keeps a
         non-admin from ever mounting the table. --}}
    @if ($isAdmin)
      <livewire:admin.student.student-table />
    @endif
  </div>

  {{-- ======================================================= Reset password --}}
  <flux:modal name="reset-password" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Reset password?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->user?->name ?? 'No name' }}</strong> · matric no. {{ $selected->matric_number }}
          </flux:text>
        </div>

        <flux:text>
          Their current password is cleared and any sign-in code already sent stops working.
          At their next sign-in they verify by email and choose a new password.
        </flux:text>

        @if (blank($selected->user?->email))
          <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.heading>This student has no email address</flux:callout.heading>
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
</div>
