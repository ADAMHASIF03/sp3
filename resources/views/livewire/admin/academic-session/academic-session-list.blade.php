<div>
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Academic sessions. Flux free components only (no PowerGrid:
         a few sessions per year, so a plain Flux table is enough). --}}
    <div class="mb-6">
      <flux:heading size="xl" level="1" class="font-serif">Academic Sessions</flux:heading>
      <flux:text class="mt-1">
        One session is active per programme type. Use a row's Actions menu to activate it, open or close its evaluation,
        show or hide its results to lecturers, or set its dates.
      </flux:text>
    </div>

    <flux:card class="overflow-hidden p-0">
      {{-- Filters --}}
      <div class="flex flex-col gap-3 border-b border-zinc-200 px-6 py-4 sm:flex-row sm:items-end dark:border-white/10">
        <div class="w-full sm:w-72">
          {{-- .live: a filter should apply as soon as it is picked (no search box to debounce). --}}
          <flux:select wire:model.live="typeFilter" label="Programme type">
            <flux:select.option value="">All programme types</flux:select.option>
            @foreach ($programmeTypes as $type)
              <flux:select.option value="{{ $type->id }}">{{ $type->name }}</flux:select.option>
            @endforeach
          </flux:select>
        </div>

        <div class="w-full sm:w-48">
          {{-- .live: same as above. --}}
          <flux:select wire:model.live="statusFilter" label="Status">
            <flux:select.option value="">All statuses</flux:select.option>
            <flux:select.option value="active">Active</flux:select.option>
            <flux:select.option value="inactive">Inactive</flux:select.option>
          </flux:select>
        </div>

        @if ($filtering)
          <flux:button variant="ghost" icon="x-mark" wire:click="clearFilters">Clear filters</flux:button>
        @endif
      </div>

      <div class="table-brand">
        {{-- pagination:class goes to Flux's own pagination footer: same side
             padding as the rows, and room below it inside the card. --}}
        <flux:table :paginate="$sessions" pagination:class="px-6 pb-3">
          <flux:table.columns>
            <flux:table.column>Academic year</flux:table.column>
            <flux:table.column>Term</flux:table.column>
            <flux:table.column>Code</flux:table.column>
            <flux:table.column>Programme type</flux:table.column>
            <flux:table.column>Start date</flux:table.column>
            <flux:table.column>End date</flux:table.column>
            <flux:table.column>Status</flux:table.column>
            <flux:table.column>Evaluation</flux:table.column>
            <flux:table.column>Results</flux:table.column>
            <flux:table.column align="end"><span class="sr-only">Actions</span></flux:table.column>
          </flux:table.columns>

          <flux:table.rows>
            @forelse ($sessions as $session)
              @php
                $id     = $session->academic_sessions_id;
                $active = $session->status === 'Y';
                $open   = $active && $session->evaluation_open === 'Y';
                $dated  = $session->start_date && $session->end_date;
                $released = $session->resultsReleased();
              @endphp

              <flux:table.row wire:key="session-{{ $id }}">
                <flux:table.cell variant="strong">{{ $session->academic_year ?? '—' }}</flux:table.cell>
                <flux:table.cell>{{ $session->term ? 'Semester ' . $session->term : '—' }}</flux:table.cell>
                <flux:table.cell>{{ $session->session_code ?? '—' }}</flux:table.cell>
                <flux:table.cell>
                  @if ($session->programmeType)
                    <flux:badge size="sm" color="blue">{{ $session->programmeType->name }}</flux:badge>
                  @else
                    —
                  @endif
                </flux:table.cell>
                <flux:table.cell>
                  @if ($session->start_date)
                    {{ \Illuminate\Support\Carbon::parse($session->start_date)->format('j M Y') }}
                  @else
                    <flux:badge size="sm" color="amber">Not set</flux:badge>
                  @endif
                </flux:table.cell>
                <flux:table.cell>
                  @if ($session->end_date)
                    {{ \Illuminate\Support\Carbon::parse($session->end_date)->format('j M Y') }}
                  @else
                    <flux:badge size="sm" color="amber">Not set</flux:badge>
                  @endif
                </flux:table.cell>
                <flux:table.cell>
                  <flux:badge size="sm" :color="$active ? 'green' : 'zinc'">{{ $active ? 'Active' : 'Inactive' }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell>
                  <flux:badge size="sm" :color="$open ? 'green' : 'zinc'">{{ $open ? 'Open' : 'Closed' }}</flux:badge>
                </flux:table.cell>
                <flux:table.cell>
                  <flux:badge size="sm" :color="$released ? 'green' : 'zinc'">{{ $released ? 'Shown' : 'Hidden' }}</flux:badge>
                </flux:table.cell>

                {{-- Only the actions that make sense for this session. The server
                     checks again in each method (admin, and the session's state). --}}
                <flux:table.cell align="end">
                  <flux:dropdown position="bottom" align="end">
                    <flux:button size="sm" icon:trailing="chevron-down">Actions</flux:button>

                    <flux:menu>
                      <flux:menu.item icon="calendar-days" wire:click="editDates({{ $id }})">
                        {{ $dated ? 'Edit dates' : 'Set dates' }}
                      </flux:menu.item>

                      <flux:menu.separator />

                      @unless ($active)
                        <flux:menu.item icon="bolt" wire:click="confirmActivate({{ $id }})">Activate session</flux:menu.item>
                      @endunless

                      @if ($active && ! $open)
                        <flux:menu.item icon="play" wire:click="openEvaluation({{ $id }})">Open evaluation</flux:menu.item>
                      @endif

                      @if ($open)
                        <flux:menu.item icon="stop" variant="danger" wire:click="confirmCloseEvaluation({{ $id }})">Close evaluation</flux:menu.item>
                      @endif

                      <flux:menu.separator />

                      @if ($released)
                        <flux:menu.item icon="eye-slash" wire:click="hideResults({{ $id }})">Hide results from lecturers</flux:menu.item>
                      @else
                        <flux:menu.item icon="eye" wire:click="confirmReleaseResults({{ $id }})">Show results to lecturers</flux:menu.item>
                      @endif
                    </flux:menu>
                  </flux:dropdown>
                </flux:table.cell>
              </flux:table.row>
            @empty
              <flux:table.row>
                <flux:table.cell colspan="10" class="py-10 text-center">
                  @if ($filtering)
                    No sessions match these filters.
                  @else
                    No academic sessions yet.
                  @endif
                </flux:table.cell>
              </flux:table.row>
            @endforelse
          </flux:table.rows>
        </flux:table>
      </div>
    </flux:card>
  </div>

  {{-- ============================================================ Activate --}}
  <flux:modal name="activate-session" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Activate this session?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->programmeType->name ?? 'Unknown type' }}</strong>:
            {{ $selected->academic_year }}, Semester {{ $selected->term }}
            ({{ $selected->session_code }})
          </flux:text>
          <flux:text class="mt-2">
            The session that is active now for this programme type will be deactivated and its evaluation closed.
          </flux:text>
        </div>

        @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedClosing, 'closing' => true])

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="primary" wire:click="activateSelected">Activate</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>

  {{-- ===================================================== Close evaluation --}}
  <flux:modal name="close-evaluation" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Close evaluation?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->programmeType->name ?? 'Unknown type' }}</strong>:
            {{ $selected->academic_year }}, Semester {{ $selected->term }}
          </flux:text>
          <flux:text class="mt-2">
            Students will no longer be able to submit. Existing submissions and reports are not affected,
            and you can open it again later.
          </flux:text>
        </div>

        @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedHere, 'closing' => false])

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="danger" wire:click="closeSelectedEvaluation">Close evaluation</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>

  {{-- ======================================================= Release results --}}
  <flux:modal name="release-results" class="w-full max-w-md">
    @if ($selected)
      <div class="space-y-5">
        <div>
          <flux:heading size="lg">Show results to lecturers?</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->programmeType->name ?? 'Unknown type' }}</strong>:
            {{ $selected->academic_year }}, Semester {{ $selected->term }}
          </flux:text>
          <flux:text class="mt-2">
            Every lecturer teaching in this session will see their scores, per-question results and PDF report,
            including courses with only one or two respondents. You can hide them again later.
          </flux:text>
        </div>

        @if ($selected->evaluation_open === 'Y')
          <flux:callout color="amber" icon="exclamation-triangle">
            <flux:callout.text>
              Evaluation is still open. Lecturers will see scores change as each student submits.
              Usually results are shown after evaluation closes (week 14).
            </flux:callout.text>
          </flux:callout>
        @endif

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button variant="primary" wire:click="releaseSelectedResults">Show results</flux:button>
        </div>
      </div>
    @endif
  </flux:modal>

  {{-- ============================================================ Set dates --}}
  <flux:modal name="session-dates" class="w-full max-w-md">
    @if ($selected)
      <form wire:submit="saveDates" class="space-y-5">
        <div>
          <flux:heading size="lg">Session dates</flux:heading>
          <flux:text class="mt-2">
            <strong>{{ $selected->programmeType->name ?? 'Unknown type' }}</strong>:
            {{ $selected->academic_year }}, Semester {{ $selected->term }}
          </flux:text>
          <flux:text class="mt-2">
            These dates do not come from CLIC, so set them here. Changing them does not open or close evaluation.
          </flux:text>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <flux:field>
            <flux:label>Start date</flux:label>
            <flux:input type="date" wire:model="startDate" />
            <flux:error name="startDate" />
          </flux:field>

          <flux:field>
            <flux:label>End date</flux:label>
            <flux:input type="date" wire:model="endDate" />
            <flux:error name="endDate" />
          </flux:field>
        </div>

        <div class="flex gap-2">
          <flux:spacer />
          <flux:modal.close>
            <flux:button variant="ghost">Cancel</flux:button>
          </flux:modal.close>
          <flux:button type="submit" variant="primary">Save dates</flux:button>
        </div>
      </form>
    @endif
  </flux:modal>
</div>
