@php
  $user  = $lecturer->user;
  $pct   = $totalPairings > 0 ? (int) round($evaluatedCount / $totalPairings * 100) : 0;
  $never = $user && blank($user->password);
  $statsByCourse = $courseStats->keyBy('course_id');
@endphp

<div>
  <div class="mx-auto max-w-[85rem] space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Lecturers → one lecturer. Flux free components only. --}}

    <flux:button variant="ghost" size="sm" icon="arrow-left" :href="route('admin.lecturer.list')" wire:navigate>
      Back to lecturers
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
          @if ($lecturer->headedDepartment)
            <flux:badge color="blue" icon="document-chart-bar">HOD of {{ $lecturer->headedDepartment->name }}</flux:badge>
          @endif
          @if ($lecturer->can_view_faculty_reports)
            <flux:badge color="indigo" icon="chart-bar">Faculty reports</flux:badge>
          @endif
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
          <dt><flux:text class="text-xs">Staff no.</flux:text></dt>
          <dd class="mt-1"><flux:heading>{{ $lecturer->staff_number ?: '—' }}</flux:heading></dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Faculty</flux:text></dt>
          <dd class="mt-1">
            @if ($lecturer->faculty)
              <flux:heading>{{ $lecturer->faculty->faculty_name }}</flux:heading>
            @else
              <flux:badge size="sm" color="amber">No faculty</flux:badge>
            @endif
          </dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Department</flux:text></dt>
          <dd class="mt-1">
            @if ($lecturer->department)
              <flux:heading>{{ $lecturer->department->name }}</flux:heading>
              <flux:text class="text-xs">
                {{ $lecturer->department_tagged_by === 'admin' ? 'Set by admin' : 'Self-tagged' }}
              </flux:text>
            @else
              <flux:badge size="sm" color="amber">No department</flux:badge>
            @endif
          </dd>
        </div>
        <div>
          <dt><flux:text class="text-xs">Active sessions</flux:text></dt>
          <dd class="mt-1">
            @forelse ($sessions as $s)
              <div class="flex flex-wrap items-center gap-1.5 {{ $loop->first ? '' : 'mt-1.5' }}">
                <flux:heading>Semester {{ $s->term }} · {{ $s->academic_year }}</flux:heading>
                @if ($s->programmeType)
                  <flux:badge size="sm" color="blue">{{ $s->programmeType->name }}</flux:badge>
                @endif
              </div>
            @empty
              <flux:text>None</flux:text>
            @endforelse
          </dd>
        </div>
      </dl>
    </flux:card>

    {{-- ===================================================== Summary --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <x-stat-card tone="brand" label="Students">
        <x-slot:icon><flux:icon.users variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($uniqueStudents) }}
        <x-slot:hint>Unique students paired</x-slot:hint>
      </x-stat-card>

      <x-stat-card tone="muted" label="Evaluations owed">
        <x-slot:icon><flux:icon.clipboard-document-list variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($totalPairings) }}
        <x-slot:hint>One per student per course</x-slot:hint>
      </x-stat-card>

      <x-stat-card tone="success" label="Evaluated">
        <x-slot:icon><flux:icon.check-circle variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($evaluatedCount) }}
        <x-slot:hint>{{ $pct }}% complete</x-slot:hint>
        <x-slot:action>
          <flux:button size="sm" variant="ghost" wire:click="$set('statusFilter', 'done')">List them</flux:button>
        </x-slot:action>
      </x-stat-card>

      <x-stat-card :tone="$pendingCount > 0 ? 'warning' : 'muted'" label="Not yet evaluated">
        <x-slot:icon><flux:icon.clock variant="mini" class="size-4" /></x-slot:icon>
        {{ number_format($pendingCount) }}
        <x-slot:hint>Students still to submit</x-slot:hint>
        <x-slot:action>
          <flux:button size="sm" variant="ghost" wire:click="showPending">List them</flux:button>
        </x-slot:action>
      </x-stat-card>
    </div>

    {{-- ===================================================== Courses --}}
    <flux:card class="overflow-hidden p-0">
      <div class="px-6 py-4">
        <flux:heading size="lg">Courses this semester</flux:heading>
        <flux:text class="mt-1">{{ $courses->count() }} course(s) assigned in the current session.</flux:text>
      </div>

      <div class="table-brand">
        <flux:table>
          <flux:table.columns>
            <flux:table.column>Course</flux:table.column>
            <flux:table.column align="end">Students</flux:table.column>
            <flux:table.column align="end">Evaluated</flux:table.column>
            <flux:table.column align="end">Pending</flux:table.column>
            <flux:table.column>Progress</flux:table.column>
          </flux:table.columns>

          <flux:table.rows>
            @forelse ($courses as $course)
              @php
                $st   = $statsByCourse->get($course->course_id);
                $tot  = (int) ($st->total ?? 0);
                $done = (int) ($st->evaluated ?? 0);
                $cp   = $tot > 0 ? (int) round($done / $tot * 100) : 0;
              @endphp

              <flux:table.row wire:key="course-{{ $course->course_id }}">
                <flux:table.cell>
                  <div class="font-medium text-zinc-800 dark:text-white">{{ $course->course_code }}</div>
                  <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $course->course_name }}</div>
                </flux:table.cell>
                <flux:table.cell align="end">{{ $tot }}</flux:table.cell>
                <flux:table.cell align="end">{{ $done }}</flux:table.cell>
                <flux:table.cell align="end">
                  @if ($tot - $done > 0)
                    <flux:button size="xs" variant="ghost" wire:click="showPending({{ $course->course_id }})">
                      {{ $tot - $done }}
                    </flux:button>
                  @else
                    0
                  @endif
                </flux:table.cell>
                <flux:table.cell class="min-w-40">
                  @if ($tot === 0)
                    <flux:text class="text-xs">No students paired</flux:text>
                  @else
                    {{-- Plain bar (flux:progress only reads its value on first load). --}}
                    <div class="flex items-center gap-2">
                      <div class="h-2 flex-1 overflow-hidden rounded-full bg-zinc-200 dark:bg-white/10">
                        <div class="h-full rounded-full {{ $cp === 100 ? 'bg-green-500' : 'bg-accent' }}" style="width: {{ $cp }}%"></div>
                      </div>
                      <span class="w-10 text-right text-xs tabular-nums text-zinc-500 dark:text-zinc-400">{{ $cp }}%</span>
                    </div>
                  @endif
                </flux:table.cell>
              </flux:table.row>
            @empty
              <flux:table.row>
                <flux:table.cell colspan="5" class="py-8 text-center">No courses assigned this semester.</flux:table.cell>
              </flux:table.row>
            @endforelse
          </flux:table.rows>
        </flux:table>
      </div>
    </flux:card>

    {{-- ===================================================== Students --}}
    <flux:card class="overflow-hidden p-0">
      <div class="px-6 pt-4">
        <flux:heading size="lg">Students assigned to evaluate</flux:heading>
        <flux:text class="mt-1">One row per student per course. {{ number_format($students->total()) }} row(s).</flux:text>
      </div>

      <div class="flex flex-col gap-3 border-b border-zinc-200 px-6 py-4 sm:flex-row sm:items-end dark:border-white/10">
        <div class="w-full sm:max-w-xs">
          {{-- .live + debounce: results update while typing, without a request per key. --}}
          <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Name or matric no." clearable label="Search" />
        </div>

        <div class="w-full sm:w-56">
          {{-- .live: a filter applies as soon as it is picked. --}}
          <flux:select wire:model.live="courseFilter" label="Course">
            <flux:select.option value="">All courses</flux:select.option>
            @foreach ($courseStats as $cs)
              <flux:select.option value="{{ $cs->course_id }}">{{ $cs->course_code }} ({{ $cs->total }})</flux:select.option>
            @endforeach
          </flux:select>
        </div>

        <div class="w-full sm:w-52">
          {{-- .live: same as above. --}}
          <flux:select wire:model.live="statusFilter" label="Status">
            <flux:select.option value="">All</flux:select.option>
            <flux:select.option value="pending">Not yet evaluated</flux:select.option>
            <flux:select.option value="done">Evaluated</flux:select.option>
          </flux:select>
        </div>

        @if ($filtering)
          <flux:button variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
        @endif
      </div>

      <div class="table-brand">
        <flux:table :paginate="$students" pagination:class="px-6 pb-3">
          <flux:table.columns>
            <flux:table.column>Student</flux:table.column>
            <flux:table.column>Matric no.</flux:table.column>
            <flux:table.column>Programme</flux:table.column>
            <flux:table.column>Course</flux:table.column>
            <flux:table.column>Status</flux:table.column>
          </flux:table.columns>

          <flux:table.rows>
            @forelse ($students as $row)
              <flux:table.row wire:key="sla-{{ $row->id }}">
                <flux:table.cell>
                  <flux:link :href="route('admin.student.show', $row->student_id)" wire:navigate class="font-medium">
                    {{ $row->student_name ?? 'Unknown' }}
                  </flux:link>
                  @if ($row->student_email)
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $row->student_email }}</div>
                  @endif
                </flux:table.cell>
                <flux:table.cell>{{ $row->matric_number }}</flux:table.cell>
                <flux:table.cell>{{ $row->programme_code ?? '—' }}</flux:table.cell>
                <flux:table.cell>
                  <span title="{{ $row->course_name }}">{{ $row->course_code }}</span>
                </flux:table.cell>
                <flux:table.cell>
                  @if ($row->has_evaluated)
                    <flux:badge size="sm" color="green">Evaluated</flux:badge>
                  @else
                    <flux:badge size="sm" color="amber">Not yet</flux:badge>
                  @endif
                </flux:table.cell>
              </flux:table.row>
            @empty
              <flux:table.row>
                <flux:table.cell colspan="5" class="py-10 text-center">
                  @if ($filtering)
                    No students match these filters.
                  @else
                    No students are paired with this lecturer in the current session.
                  @endif
                </flux:table.cell>
              </flux:table.row>
            @endforelse
          </flux:table.rows>
        </flux:table>
      </div>
    </flux:card>
  </div>
</div>
