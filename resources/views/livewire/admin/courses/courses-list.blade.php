<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Courses. Flux free components + PowerGrid only. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Courses</flux:heading>
      <flux:text class="mt-1">All courses, the programmes they belong to, and how many teaching assignments and enrolments each has.</flux:text>
    </div>

    {{-- Search, faculty / programme filters, sorting, column toggle, export and
         pagination live in CourseTable. --}}
    <livewire:admin.courses.course-table />
  </div>
</div>
