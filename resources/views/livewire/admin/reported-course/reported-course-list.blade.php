<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Reported courses (audit F2, option B). A short list, so a plain
         Flux table (no PowerGrid), like Academic Sessions. --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Reported Courses</flux:heading>
      <flux:text class="mt-1">
        Lecturers reported these courses as not theirs. Students choose their own lecturers, so a course can be listed
        under the wrong person. Use a row's Actions menu to remove the lecturer from the course, or keep it.
      </flux:text>
    </div>

    <flux:card class="overflow-hidden p-0">
      <div class="table-brand">
        <flux:table>
          <flux:table.columns>
            <flux:table.column>Lecturer</flux:table.column>
            <flux:table.column>Course</flux:table.column>
            <flux:table.column>Session</flux:table.column>
            <flux:table.column align="end">Students</flux:table.column>
            <flux:table.column align="end">Evaluated</flux:table.column>
            <flux:table.column>Reported</flux:table.column>
            <flux:table.column align="end"><span class="sr-only">Actions</span></flux:table.column>
          </flux:table.columns>

          <flux:table.rows>
            @forelse ($reports as $report)
              <flux:table.row :key="$report->id">
                <flux:table.cell>
                  <div class="font-medium text-zinc-800 dark:text-white">{{ $report->lecturer_name ?? 'Unknown' }}</div>
                  <div class="text-xs text-zinc-500">{{ $report->staff_number }}</div>
                </flux:table.cell>
                <flux:table.cell>
                  <div class="font-medium text-zinc-800 dark:text-white">{{ $report->course_code }}</div>
                  <div class="max-w-64 truncate text-xs text-zinc-500" title="{{ $report->course_name }}">{{ $report->course_name }}</div>
                </flux:table.cell>
                <flux:table.cell>
                  {{ $report->academic_year }}, Semester {{ $report->term }}
                  @if ($report->evaluation_open === 'Y')
                    <flux:badge size="sm" color="green" class="ms-1">Open</flux:badge>
                  @endif
                </flux:table.cell>
                <flux:table.cell align="end" class="tabular-nums">{{ number_format($report->students) }}</flux:table.cell>
                <flux:table.cell align="end" class="tabular-nums">{{ number_format($report->responses) }}</flux:table.cell>
                <flux:table.cell class="whitespace-nowrap">
                  {{ \Illuminate\Support\Carbon::parse($report->reported_at)->format('j M Y, g:i a') }}
                </flux:table.cell>
                <flux:table.cell align="end">
                  <flux:dropdown position="bottom" align="end">
                    <flux:button size="sm" variant="ghost" icon:trailing="chevron-down">Actions</flux:button>
                    <flux:menu>
                      <flux:menu.item icon="check" wire:click="keep({{ $report->id }})">Keep: lecturer teaches it</flux:menu.item>
                      <flux:menu.separator />
                      <flux:menu.item icon="trash" variant="danger" wire:click="confirmRemove({{ $report->id }})">
                        Remove lecturer from course
                      </flux:menu.item>
                    </flux:menu>
                  </flux:dropdown>
                </flux:table.cell>
              </flux:table.row>
            @empty
              <flux:table.row>
                <flux:table.cell colspan="7" class="py-10 text-center">
                  <flux:text>No reported courses. Lecturers report a course from their dashboard with "Not my course".</flux:text>
                </flux:table.cell>
              </flux:table.row>
            @endforelse
          </flux:table.rows>
        </flux:table>
      </div>
    </flux:card>
  </div>

  {{-- ============================================================ Remove --}}
  <flux:modal name="remove-course" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Remove lecturer from course?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->lecturer_name }}</strong> from
            <strong>{{ $selected->course_code }}</strong> {{ $selected->course_name }}
            ({{ $selected->academic_year }}, Semester {{ $selected->term }})
          </flux:text>
        </div>

        <flux:callout color="red" icon="exclamation-triangle">
          <flux:callout.text>
            This deletes {{ number_format($selected->students) }} student choice(s) of this lecturer for the course and
            the evaluations from {{ number_format($selected->responses) }} student(s). It cannot be undone.
            @if ($selected->evaluation_open === 'Y')
              The students can then choose their real lecturer and evaluate again.
            @else
              Evaluation is closed, so the students cannot choose another lecturer until it reopens.
            @endif
          </flux:callout.text>
        </flux:callout>

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="danger" wire:click="removeSelected">Remove and delete</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>
</div>
