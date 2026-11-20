<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Lecturer → My Teaching Assignments. Flux free components + PowerGrid only. --}}

    {{-- Header --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">My Teaching Assignments</flux:heading>
      <flux:text class="mt-1">
        Lecturer: {{ $lecturer->user?->name ?? 'Unknown' }}
        @if ($lecturer->staff_number)
          ({{ $lecturer->staff_number }})
        @endif
      </flux:text>

      {{-- Active sessions: one pill each, with the programme type so sessions
           sharing a term and year (e.g. Diploma and Degree) can be told apart. --}}
      <div class="mt-3 flex flex-wrap items-center gap-2">
        @forelse ($activeSessions as $s)
          <flux:badge size="sm" color="green" icon="calendar" wire:key="active-{{ $s->academic_sessions_id }}">
            Term {{ $s->term }}, {{ $s->academic_year }}
            @if ($s->programmeType?->name)
              · {{ $s->programmeType->name }}
            @endif
          </flux:badge>
        @empty
          <flux:badge size="sm" color="zinc">No active academic session</flux:badge>
        @endforelse
      </div>
    </div>

    {{-- Flash messages --}}
    @if (session()->has("success"))
      <flux:callout class="mb-4" color="green" icon="check-circle" :heading="session('success')" />
    @endif

    @if (session()->has("error"))
      <flux:callout class="mb-4" color="red" icon="x-circle" :heading="session('error')" />
    @endif

    {{-- Table (PowerGrid, Flux theme). Search, Status / Session filters, column
         toggle and pagination live in TeachingAssignmentTable. Plain table, no
         expandable rows; on phones it scrolls sideways. Student numbers are on
         "View results". --}}
    <livewire:lecturer.teaching-assignment-table />
  </div>
</div>
