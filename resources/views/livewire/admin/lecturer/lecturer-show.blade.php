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

  {{-- Courses card --}}
  <div class="skydash-card overflow-hidden">
    <div class="border-b px-6 py-4" style="border-color: var(--skydash-row-border);">
      <h2 class="text-lg font-semibold text-gray-800 dark:text-neutral-200">
        Courses This Semester
      </h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        {{ $courses->count() }} course(s) assigned in the current session.
      </p>
    </div>

    {{-- Desktop table --}}
    <table class="skydash-table hidden md:table">
      <thead class="skydash-thead">
        <tr>
          <th class="text-left">Course Code</th>
          <th class="px-6 py-3 text-start">Course Name</th>
        </tr>
      </thead>
      <tbody class="skydash-tbody">
        @forelse ($courses as $course)
          <tr wire:key="course-{{ $course->course_id }}">
            <td class="h-px w-auto whitespace-nowrap">
              <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $course->course_code }}</span>
            </td>
            <td class="skydash-td--wrap">
              <span class="text-sm text-gray-800 dark:text-neutral-200">{{ $course->course_name }}</span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="2" class="py-8 text-center text-sm text-gray-500 dark:text-neutral-400">
              No courses assigned this semester.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>

    {{-- Mobile cards --}}
    <div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
      @forelse ($courses as $course)
        <div class="px-6 py-4" wire:key="course-m-{{ $course->course_id }}">
          <p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">{{ $course->course_code }}</p>
          <p class="text-sm text-gray-600 dark:text-neutral-400">{{ $course->course_name }}</p>
        </div>
      @empty
        <div class="px-6 py-8 text-center text-sm text-gray-500 dark:text-neutral-400">
          No courses assigned this semester.
        </div>
      @endforelse
    </div>
  </div>
</div>
