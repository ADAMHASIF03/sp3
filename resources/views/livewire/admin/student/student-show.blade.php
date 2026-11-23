@php
  $user      = $student->user;
  $programme = $student->programme;
  $never     = $user && blank($user->password);
  $pct       = $pairedCount > 0 ? (int) round($evaluatedCount / $pairedCount * 100) : 0;
@endphp

<div>
  <div class="mx-auto max-w-[85rem] space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Students → one student. Flux free components only; same layout as the lecturer page. --}}

    <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.student.list')" wire:navigate>
      Back to students
    </flux:button>

    {{-- ===================================================== Profile --}}
    <flux:card>
      <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
          <flux:heading size="xl" level="1" class="font-serif">{{ $user?->name ?? 'No name' }}</flux:heading>
          <flux:text class="mt-1">
            {{ filled($user?->email) ? $user->email : 'No email address' }}
          </flux:text>
        </div>

        <div class="flex flex-wrap gap-1.5 sm:justify-end">
          @if ($user && blank($user->email))
            <flux:badge color="red" icon="exclamation-triangle">No email · cannot sign in</flux:badge>
          @endif
          @if ($never)
            <flux:badge color="zinc">Never signed in</flux:badge>
          @endif
        </div>
      </div>

      <flux:separator class="my-5" />

      <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <dt><flux:text class="text-xs">Matric no.</flux:text></dt>
          <dd class="mt-1"><flux:heading>{{ $student->matric_number ?: '—' }}</flux:heading></dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Programme</flux:text></dt>
          <dd class="mt-1">
            @if ($programme)
              <div class="flex flex-wrap items-center gap-1.5">
                <flux:heading>{{ $programme->programme_code }}</flux:heading>
                @if ($programme->programmeType)
                  <flux:badge size="sm" color="blue">{{ $programme->programmeType->name }}</flux:badge>
                @endif
              </div>
              <flux:text class="text-xs">{{ $programme->programme_name }}</flux:text>
            @else
              <flux:badge size="sm" color="amber">No programme</flux:badge>
            @endif
          </dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Faculty</flux:text></dt>
          <dd class="mt-1">
            @if ($programme?->faculty)
              <flux:heading>{{ $programme->faculty->faculty_name }}</flux:heading>
            @else
              <flux:badge size="sm" color="amber">No faculty</flux:badge>
            @endif
          </dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Current session</flux:text></dt>
          <dd class="mt-1">
            @if ($session)
              <div class="flex flex-wrap items-center gap-1.5">
                <flux:heading>Semester {{ $session->term }} · {{ $session->academic_year }}</flux:heading>
                @if ($session->programmeType)
                  <flux:badge size="sm" color="blue">{{ $session->programmeType->name }}</flux:badge>
                @endif
              </div>
              <flux:text class="text-xs">Evaluation {{ $session->evaluation_open === 'Y' ? 'open' : 'closed' }}</flux:text>
            @else
              <flux:text>None for this programme type</flux:text>
            @endif
          </dd>
        </div>
      </dl>
    </flux:card>

    {{-- ===================================================== Summary --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <x-stat-card tone="brand" label="Courses">
        <x-slot:icon><flux:icon.book-open variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($courseCount) }}
        <x-slot:hint>Enrolled this session</x-slot:hint>
      </x-stat-card>

      <x-stat-card tone="muted" label="Lecturers to evaluate">
        <x-slot:icon><flux:icon.users variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($pairedCount) }}
        <x-slot:hint>One evaluation each</x-slot:hint>
      </x-stat-card>

      <x-stat-card tone="success" label="Evaluated">
        <x-slot:icon><flux:icon.check-circle variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($evaluatedCount) }}
        <x-slot:hint>{{ $pct }}% complete</x-slot:hint>
      </x-stat-card>

      <x-stat-card :tone="$pendingCount > 0 ? 'warning' : 'muted'" label="Still to evaluate">
        <x-slot:icon><flux:icon.clock variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($pendingCount) }}
        <x-slot:hint>
          {{ $unchosenCount > 0 ? "{$unchosenCount} course(s) with no lecturer chosen" : 'Lecturers not evaluated yet' }}
        </x-slot:hint>
      </x-stat-card>
    </div>

    {{-- ===================================================== Courses and lecturers --}}
    <flux:card class="overflow-hidden p-0">
      <div class="px-6 py-4">
        <flux:heading size="lg">Courses and lecturers this semester</flux:heading>
        <flux:text class="mt-1">One row per lecturer the student evaluates for each course.</flux:text>
      </div>

      <div class="table-brand">
        <flux:table>
          <flux:table.columns>
            <flux:table.column>Course</flux:table.column>
            <flux:table.column>Lecturer</flux:table.column>
            <flux:table.column>Status</flux:table.column>
          </flux:table.columns>

          <flux:table.rows>
            @forelse ($rows as $row)
              <flux:table.row wire:key="row-{{ $row->course_id }}-{{ $row->lecturer_id ?? 'none' }}">
                <flux:table.cell>
                  <div class="font-medium text-zinc-800 dark:text-white">{{ $row->course_code }}</div>
                  <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $row->course_name }}</div>
                </flux:table.cell>
                <flux:table.cell>
                  @if ($row->lecturer_id)
                    <flux:link :href="route('admin.lecturer.show', $row->lecturer_id)" wire:navigate class="font-medium">
                      {{ $row->lecturer_name ?? 'No name' }}
                    </flux:link>
                  @else
                    <flux:text>—</flux:text>
                  @endif
                </flux:table.cell>
                <flux:table.cell>
                  @if (! $row->lecturer_id)
                    <flux:badge size="sm" color="zinc">No lecturer chosen</flux:badge>
                  @elseif ($row->has_evaluated)
                    <flux:badge size="sm" color="green">Evaluated</flux:badge>
                  @else
                    <flux:badge size="sm" color="amber">Not yet</flux:badge>
                  @endif
                </flux:table.cell>
              </flux:table.row>
            @empty
              <flux:table.row>
                <flux:table.cell colspan="3" class="py-8 text-center">
                  {{ $session ? 'No courses enrolled this semester.' : 'No active session for this student\'s programme type.' }}
                </flux:table.cell>
              </flux:table.row>
            @endforelse
          </flux:table.rows>
        </flux:table>
      </div>
    </flux:card>
  </div>
</div>
