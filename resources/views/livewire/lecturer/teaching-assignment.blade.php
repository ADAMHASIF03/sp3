<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

    {{-- Header --}}
    <div class="mb-6">
      <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">My Teaching Assignments</h2>
      <p class="text-sm text-gray-600 dark:text-neutral-400">
        @if ($activeSessions->isEmpty())
          No active academic session
        @else
          Active:
          {{ $activeSessions->map(fn ($s) => "Term {$s->term}, {$s->academic_year}")->join(' | ') }}
        @endif
      </p>
      <p class="mt-1 text-xs text-gray-500 dark:text-neutral-500">
        Lecturer: {{ $lecturer->user?->name ?? 'Unknown' }}
        @if ($lecturer->staff_number)
          ({{ $lecturer->staff_number }})
        @endif
      </p>
    </div>

    {{-- Table (PowerGrid, SP3 theme). Search, Status / Session filters, column
         toggle and pagination live in TeachingAssignmentTable. On phones it
         keeps Course name + View results and folds the rest into an
         expandable row, replacing the old separate mobile cards. --}}
    <livewire:lecturer.teaching-assignment-table />
  </div>

	<!-- Flash messages -->
	@if (session()->has("success"))
		<div class="mx-auto max-w-[85rem] px-4">
			<div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
				<div class="flex items-center gap-3">
					<svg class="size-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
					</svg>
					<p class="font-medium text-green-800 dark:text-green-200">{{ session("success") }}</p>
				</div>
			</div>
		</div>
	@endif

	@if (session()->has("error"))
		<div class="mx-auto max-w-[85rem] px-4">
			<div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800 dark:bg-red-900/20">
				<div class="flex items-center gap-3">
					<svg class="size-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
					</svg>
					<p class="font-medium text-red-800 dark:text-red-200">{{ session("error") }}</p>
				</div>
			</div>
		</div>
	@endif
</div>
