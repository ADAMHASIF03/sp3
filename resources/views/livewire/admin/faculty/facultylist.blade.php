<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Faculty. Flux free components + PowerGrid only. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Faculty</flux:heading>
      <flux:text class="mt-1">All faculties in the university, with their departments, programmes and lecturers.</flux:text>
    </div>

    {{-- Search, sorting, column toggle, export and pagination live in FacultyTable. --}}
    <livewire:admin.faculty.faculty-table />
  </div>
</div>
