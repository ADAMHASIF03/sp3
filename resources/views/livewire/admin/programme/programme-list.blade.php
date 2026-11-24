<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Programmes. Flux free components + PowerGrid only. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Programmes</flux:heading>
      <flux:text class="mt-1">All programmes offered in the university.</flux:text>
    </div>

    {{-- Search, faculty / type / level filters, sorting, column toggle, export
         and pagination live in ProgrammeTable. --}}
    <livewire:admin.programme.programme-table />
  </div>
</div>
