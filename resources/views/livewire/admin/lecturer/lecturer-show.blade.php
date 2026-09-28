<div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

  {{-- Back link --}}
  <a href="{{ route('admin.lecturer.list') }}" wire:navigate
     class="inline-flex items-center gap-x-1 text-sm mb-4" style="color: var(--skydash-primary-600);">
    &larr; Back to lecturers
  </a>

  {{-- Lecturer header card --}}
  <div class="skydash-card mb-6 p-6">
    <h1 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">
      {{ $lecturer->user->name ?? 'No Name' }}
    </h1>
    <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-gray-600 dark:text-neutral-400">
      <span>Staff No:
        <span class="font-medium text-gray-800 dark:text-neutral-200">{{ $lecturer->staff_number }}</span>
      </span>
      <span>Faculty:
        <span class="font-medium text-gray-800 dark:text-neutral-200">{{ $lecturer->faculty->faculty_name ?? '—' }}</span>
      </span>
      <span>Department:
        <span class="font-medium text-gray-800 dark:text-neutral-200">{{ $lecturer->department->name ?? '—' }}</span>
      </span>
      <span>Active sessions:
        <span class="font-medium text-gray-800 dark:text-neutral-200">
          {{ $sessions->isEmpty()
              ? 'None'
              : $sessions->map(fn ($s) => "Term {$s->term} · {$s->academic_year}")->join(' | ') }}
        </span>
      </span>
    </div>
  </div>

  {{-- Summary tiles --}}
  @php
    $pct = $totalPairings > 0 ? round($evaluatedCount / $totalPairings * 100) : 0;
  @endphp
  <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="skydash-card p-5">
      <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-neutral-400">Students</p>
      <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-neutral-200">{{ number_format($uniqueStudents) }}</p>
      <p class="text-xs text-gray-500 dark:text-neutral-400">unique students assigned</p>
    </div>
    <div class="skydash-card p-5">
      <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-neutral-400">Evaluations owed</p>
      <p class="mt-1 text-2xl font-semibold text-gray-800 dark:text-neutral-200">{{ number_format($totalPairings) }}</p>
      <p class="text-xs text-gray-500 dark:text-neutral-400">one per student per course</p>
    </div>
    <button type="button" wire:click="$set('statusFilter', 'done')"
            class="skydash-card p-5 text-left hover:opacity-90">
      <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-neutral-400">Evaluated</p>
      <p class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($evaluatedCount) }}</p>
      <p class="text-xs text-gray-500 dark:text-neutral-400">{{ $pct }}% complete</p>
    </button>
    <button type="button" wire:click="showPending"
            class="skydash-card p-5 text-left hover:opacity-90">
      <p class="text-xs uppercase tracking-wide text-gray-500 dark:text-neutral-400">Not yet evaluated</p>
      <p class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ number_format($pendingCount) }}</p>
      <p class="text-xs text-gray-500 dark:text-neutral-400">click to list them</p>
    </button>
  </div>

  {{-- Courses + progress card --}}
  @php $statsByCourse = $courseStats->keyBy('course_id'); @endphp
  <div class="skydash-card mb-6 overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--skydash-row-border);">
      <h2 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Courses This Semester</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        {{ $courses->count() }} course(s) assigned in the current session.
      </p>
    </div>

    <div class="overflow-x-auto">
      <table class="skydash-table">
        <thead class="skydash-thead">
          <tr>
            <th class="text-left">Course Code</th>
            <th class="px-6 py-3 text-start">Course Name</th>
            <th class="px-6 py-3 text-end">Students</th>
            <th class="px-6 py-3 text-end">Evaluated</th>
            <th class="px-6 py-3 text-end">Pending</th>
            <th class="px-6 py-3 text-start">Progress</th>
          </tr>
        </thead>
        <tbody class="skydash-tbody">
          @forelse ($courses as $course)
            @php
              $st   = $statsByCourse->get($course->course_id);
              $tot  = (int) ($st->total ?? 0);
              $done = (int) ($st->evaluated ?? 0);
              $cp   = $tot > 0 ? round($done / $tot * 100) : 0;
            @endphp
            <tr wire:key="course-{{ $course->course_id }}">
              <td class="whitespace-nowrap">
                <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $course->course_code }}</span>
              </td>
              <td class="skydash-td--wrap">
                <span class="text-sm text-gray-800 dark:text-neutral-200">{{ $course->course_name }}</span>
              </td>
              <td class="text-end text-sm text-gray-800 dark:text-neutral-200">{{ $tot }}</td>
              <td class="text-end text-sm text-emerald-600 dark:text-emerald-400">{{ $done }}</td>
              <td class="text-end text-sm">
                @if ($tot - $done > 0)
                  <button type="button" class="font-medium text-amber-600 underline dark:text-amber-400"
                          wire:click="showPending({{ $course->course_id }})">
                    {{ $tot - $done }}
                  </button>
                @else
                  <span class="text-gray-400">0</span>
                @endif
              </td>
              <td class="min-w-40">
                @if ($tot === 0)
                  <span class="text-xs text-gray-400 dark:text-neutral-500">No students paired</span>
                @else
                  <div class="flex items-center gap-2">
                    <div class="h-2 w-28 overflow-hidden rounded-full bg-gray-200 dark:bg-neutral-700">
                      <div class="h-full rounded-full bg-emerald-500" style="width: {{ $cp }}%"></div>
                    </div>
                    <span class="text-xs text-gray-600 dark:text-neutral-400">{{ $cp }}%</span>
                  </div>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="py-8 text-center text-sm text-gray-500 dark:text-neutral-400">
                No courses assigned this semester.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Student list card (admin only — component aborts for non-admins) --}}
  <div class="skydash-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--skydash-row-border);">
      <h2 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">Students Assigned to Evaluate</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        One row per student per course. Showing {{ $students->total() }} row(s).
      </p>
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
         style="border-color: var(--skydash-row-border);">
      <div class="flex flex-col gap-3 md:flex-row md:items-center">
        <div class="w-full md:w-64">
          <div class="skydash-field-group">
            <div class="skydash-field-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
              </svg>
            </div>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name or matric..."
                   class="skydash-input skydash-input--with-icon @if ($search) skydash-input--with-clear @endif text-sm">
            @if ($search)
              <div class="skydash-clear" wire:click="$set('search', '')" role="button" tabindex="0" aria-label="Clear search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </div>
            @endif
          </div>
        </div>

        <div class="w-full md:w-56">
          <select wire:model.live="courseFilter" class="skydash-select text-sm">
            <option value="">All courses</option>
            @foreach ($courseStats as $cs)
              <option value="{{ $cs->course_id }}">{{ $cs->course_code }} ({{ $cs->total }})</option>
            @endforeach
          </select>
        </div>

        <div class="w-full md:w-48">
          <select wire:model.live="statusFilter" class="skydash-select text-sm">
            <option value="">All status</option>
            <option value="pending">Not yet evaluated</option>
            <option value="done">Evaluated</option>
          </select>
        </div>
      </div>

      @if ($search || $statusFilter || $courseFilter)
        <div class="flex justify-end">
          <button wire:click="clearFilters"
                  class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
            Clear All
          </button>
        </div>
      @endif
    </div>

    <div class="overflow-x-auto" wire:loading.class="opacity-60">
      <table class="skydash-table">
        <thead class="skydash-thead">
          <tr>
            <th class="text-left">Student</th>
            <th class="px-6 py-3 text-start">Matric No</th>
            <th class="px-6 py-3 text-start">Programme</th>
            <th class="px-6 py-3 text-start">Course</th>
            <th class="px-6 py-3 text-start">Status</th>
          </tr>
        </thead>
        <tbody class="skydash-tbody">
          @forelse ($students as $row)
            <tr wire:key="sla-{{ $row->id }}">
              <td class="skydash-td--wrap">
                <a href="{{ route('admin.student.show', $row->student_id) }}" wire:navigate
                   class="text-sm font-medium text-gray-800 hover:underline dark:text-neutral-200">
                  {{ $row->student_name ?? 'Unknown' }}
                </a>
                @if ($row->student_email)
                  <p class="text-xs text-gray-500 dark:text-neutral-400">{{ $row->student_email }}</p>
                @endif
              </td>
              <td class="whitespace-nowrap text-sm text-gray-800 dark:text-neutral-200">{{ $row->matric_number }}</td>
              <td class="whitespace-nowrap text-sm text-gray-600 dark:text-neutral-400">{{ $row->programme_code ?? '—' }}</td>
              <td class="whitespace-nowrap text-sm text-gray-800 dark:text-neutral-200" title="{{ $row->course_name }}">
                {{ $row->course_code }}
              </td>
              <td class="whitespace-nowrap">
                @if ($row->has_evaluated)
                  <span class="inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-800/30 dark:text-emerald-400">
                    Evaluated
                  </span>
                @else
                  <span class="inline-flex rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800 dark:bg-amber-800/30 dark:text-amber-400">
                    Not yet
                  </span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-8 text-center text-sm text-gray-500 dark:text-neutral-400">
                @if ($search || $statusFilter || $courseFilter)
                  No students match these filters.
                @else
                  No students are paired with this lecturer in the current session.
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($students->hasPages())
      <div class="border-t px-6 py-4" style="border-color: var(--skydash-row-border);">
        {{ $students->links() }}
      </div>
    @endif
  </div>
</div>
