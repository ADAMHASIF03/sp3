<div>
  <!-- Table Section -->
  <div class="mx-auto max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    <div class="flex flex-col">
      <div class="-m-1.5 overflow-x-auto">
        <div class="inline-block min-w-full p-1.5 align-middle">
          <div class="skydash-card overflow-hidden">

            <!-- Header -->
            <div class="grid gap-3 border-b px-6 py-4 md:flex md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-neutral-200">Academic Sessions</h2>
                <p class="text-sm text-gray-600 dark:text-neutral-400">All academic sessions by programme type.</p>
              </div>
            </div>

            <!-- Search and Filters Toolbar -->
            <div class="flex flex-col gap-3 border-b px-6 py-4 md:flex-row md:items-center md:justify-between"
              style="border-color: var(--skydash-row-border);">
              <div class="flex flex-col gap-3 md:flex-row md:items-center md:gap-3">

                <!-- Search -->
                <div class="w-full md:w-64">
                  <div class="skydash-field-group">
                    <div class="skydash-field-icon">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                      </svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search sessions..."
                      class="skydash-input skydash-input--with-icon @if ($search) skydash-input--with-clear @endif text-sm">
                    @if ($search)
                      <div class="skydash-clear" wire:click="$set('search', '')" role="button" tabindex="0"
                        aria-label="Clear search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </div>
                    @endif
                  </div>
                </div>

                <!-- Filter by Programme Type -->
                <div class="w-full md:w-48">
                  <select wire:model.live="programmeTypeFilter" class="skydash-select text-sm">
                    <option value="">All Types</option>
                    @foreach ($programmeTypes as $type)
                      <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Filter by Status -->
                <div class="w-full md:w-40">
                  <select wire:model.live="statusFilter" class="skydash-select text-sm">
                    <option value="">All Statuses</option>
                    <option value="Y">Active</option>
                    <option value="N">Inactive</option>
                  </select>
                </div>

                <!-- Sort -->
                <div class="w-full md:w-44">
                  <select wire:model.live="sortBy" class="skydash-select text-sm">
                    <option value="">Default Sort</option>
                    <option value="date_desc">Start Date: Newest</option>
                    <option value="date_asc">Start Date: Oldest</option>
                    <option value="year_desc">Year: Newest</option>
                    <option value="year_asc">Year: Oldest</option>
                  </select>
                </div>
              </div>

              <!-- Clear Filters -->
              <div class="flex justify-end">
                @if ($search || $programmeTypeFilter || $statusFilter || $sortBy)
                  <button wire:click="clearFilters"
                    class="inline-flex items-center gap-x-2 rounded-lg bg-[var(--skydash-primary-600)] px-3 py-2 text-sm font-medium text-white hover:opacity-90">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Clear All
                  </button>
                @endif
              </div>
            </div>

            <!-- Desktop table (md and up) -->
            <div class="hidden md:block">
            <table class="skydash-table">
                <thead class="skydash-thead">
                <tr>
                    <th scope="col" class="text-left">Academic Year</th>
                    <th scope="col" class="text-left">Term</th>
                    <th scope="col" class="text-left">Code</th>
                    <th scope="col" class="text-left">Programme Type</th>
                    <th scope="col" class="text-left">Start Date</th>
                    <th scope="col" class="text-left">End Date</th>
                    <th scope="col" class="text-left">Status</th>
                    <th scope="col" class="text-left">Evaluation</th>
                </tr>
                </thead>
                <tbody class="skydash-tbody">
                @forelse ($sessions as $session)
                    @php
                    $typeName = $session->programmeType->name ?? null;
                    $key = strtolower($typeName ?? '');
                    $untaggedHere    = $untaggedBySession[$session->academic_sessions_id] ?? 0;
                    $untaggedClosing = $untaggedByProgrammeType[$session->programme_type_id] ?? 0;
                    $colour = match (true) {
                        str_contains($key, 'asasi')   => 'bg-teal-100 text-teal-800 dark:bg-teal-800/30 dark:text-teal-400',
                        str_contains($key, 'diploma') => 'bg-blue-100 text-blue-800 dark:bg-blue-800/30 dark:text-blue-400',
                        str_contains($key, 'master')  => 'bg-pink-100 text-pink-800 dark:bg-pink-800/30 dark:text-pink-400',
                        default => 'bg-gray-100 text-gray-800 dark:bg-gray-800/30 dark:text-gray-400',
                    };
                    @endphp

                   <tr wire:key="session-row-{{ $session->academic_sessions_id }}"
                    @if ($session->academic_sessions_id === $recentlyChangedId)
                    x-data
                    x-init="$el.classList.add('bg-green-50','dark:bg-green-900/20');
                            setTimeout(() => $el.classList.remove('bg-green-50','dark:bg-green-900/20'), 2500)"
                    @endif>

                    {{-- Academic Year --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
                        {{ $session->academic_year ?? '—' }}
                        </span>
                    </td>

                    {{-- Term --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm text-gray-800 dark:text-neutral-200">
                        {{ $session->term ? 'Semester ' . $session->term : '—' }}
                        </span>
                    </td>

                    {{-- Code --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        <span class="font-mono text-xs text-gray-500 dark:text-neutral-400">
                        {{ $session->session_code ?? '—' }}
                        </span>
                    </td>

                    {{-- Programme Type --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        @if ($typeName)
                        <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-medium {{ $colour }}">
                            {{ $typeName }}
                        </span>
                        @else
                        <span class="text-xs text-gray-400 dark:text-neutral-500">— Not Set —</span>
                        @endif
                    </td>

                    {{-- Start Date --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm text-gray-800 dark:text-neutral-200">
                        {{ $session->start_date ? \Carbon\Carbon::parse($session->start_date)->format('M d, Y') : '—' }}
                        </span>
                    </td>

                    {{-- End Date --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        <span class="text-sm text-gray-800 dark:text-neutral-200">
                        {{ $session->end_date ? \Carbon\Carbon::parse($session->end_date)->format('M d, Y') : '—' }}
                        </span>
                    </td>

                    {{-- Status --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        @if ($session->status === 'Y')
                        <span class="inline-flex items-center gap-x-1 rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-800/30 dark:text-blue-400">
                            <span class="size-1.5 rounded-full bg-blue-600"></span>
                            Current
                        </span>
                        @else
                        <div class="inline-flex items-center gap-x-2">
                            <span class="inline-flex items-center gap-x-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600 dark:bg-neutral-700 dark:text-neutral-300">
                            <span class="size-1.5 rounded-full bg-gray-400"></span>
                            Inactive
                            </span>

                            <label for="activate-{{ $session->academic_sessions_id }}"
                            class="inline-flex cursor-pointer items-center gap-x-1.5 rounded-lg border border-green-600 px-3 py-1.5 text-sm font-medium text-green-700 hover:bg-green-50 dark:hover:bg-green-900/20">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            Activate
                            </label>
                        </div>

                        <input type="checkbox" id="activate-{{ $session->academic_sessions_id }}" class="delete-confirm">

                        <div class="delete-confirm-modal">
                            <div class="skydash-card mx-4 max-w-lg p-6">
                            <h3 class="mb-4 text-lg font-semibold text-green-600">Activate Academic Session</h3>
                            <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                                <strong>Are you sure you want to activate this session?</strong><br><br>
                                This will:<br>
                                • Deactivate the current session for <br>
                                <strong>{{ $typeName ?? 'this programme type' }}</strong>
                                and close its evaluation window<br>
                                • Make this the new current session<br>
                                • Students and lecturers will only see this session's data<br>
                                • Evaluation stays <strong>closed</strong> until you open it<br><br>
                                <strong>Academic Year:</strong> {{ $session->academic_year ?? '—' }}<br>
                                <strong>Term:</strong> {{ $session->term ? 'Semester ' . $session->term : '—' }}<br>
                                <strong>Programme Type:</strong> {{ $typeName ?? 'Not Set' }}<br>
                                <strong>Period:</strong>
                                {{ $session->start_date ? \Carbon\Carbon::parse($session->start_date)->format('M d, Y') : '—' }}
                                &ndash;
                                {{ $session->end_date ? \Carbon\Carbon::parse($session->end_date)->format('M d, Y') : '—' }}
                            </p>
                            @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedClosing, 'closing' => true])
                            <div class="flex gap-3">
                                <label for="activate-{{ $session->academic_sessions_id }}"
                                class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                                Cancel
                                </label>
                                <button wire:click="toggleStatus({{ $session->academic_sessions_id }})"
                                onclick="document.getElementById('activate-{{ $session->academic_sessions_id }}').checked = false"
                                class="skydash-btn flex-1 bg-green-600 text-white hover:bg-green-700">
                                Activate Session
                                </button>
                            </div>
                            </div>
                        </div>
                        @endif
                    </td>

                    {{-- Evaluation --}}
                    <td class="h-px w-auto whitespace-nowrap">
                        @if ($session->status !== 'Y')
                        <span class="text-xs text-gray-400 dark:text-neutral-500">Not current</span>

                        @elseif ($session->evaluation_open === 'Y')
                        <div class="inline-flex items-center gap-x-2">
                            <span class="inline-flex items-center gap-x-1 rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-400">
                            <span class="size-1.5 rounded-full bg-green-600"></span>
                            Open
                            </span>

                            <label for="close-eval-{{ $session->academic_sessions_id }}"
                            class="inline-flex cursor-pointer items-center gap-x-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                            Close
                            </label>
                        </div>

                        <input type="checkbox" id="close-eval-{{ $session->academic_sessions_id }}" class="delete-confirm">

                        <div class="delete-confirm-modal">
                            <div class="skydash-card skydash-card--modal mx-4 max-w-xl">
                            <h3 class="mb-4 text-lg font-semibold text-amber-600">Close Evaluation Period</h3>
                            <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                                Students under <strong>{{ $typeName ?? 'this programme type' }}</strong><br>
                                will no longer be able to submit evaluations for <br>
                                <strong>{{ $session->academic_year }}{{ $session->term ? ' — Semester ' . $session->term : '' }}</strong>.
                                <br><br>
                                Submissions already recorded are kept, and lecturer reports stay available.<br>
                                You can reopen the window at any time.
                            </p>
                            @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedHere, 'closing' => false])
                            <div class="flex gap-3">
                                <label for="close-eval-{{ $session->academic_sessions_id }}"
                                class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                                Cancel
                                </label>
                                <button wire:click="toggleEvaluation({{ $session->academic_sessions_id }})"
                                onclick="document.getElementById('close-eval-{{ $session->academic_sessions_id }}').checked = false"
                                class="skydash-btn flex-1 bg-amber-600 text-white hover:bg-amber-700">
                                Close Evaluation
                                </button>
                            </div>
                            </div>
                        </div>

                        @else
                        <div class="inline-flex items-center gap-x-2">
                            <span class="inline-flex items-center gap-x-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600 dark:bg-neutral-700 dark:text-neutral-300">
                            <span class="size-1.5 rounded-full bg-gray-400"></span>
                            Closed
                            </span>
                            <button wire:click="toggleEvaluation({{ $session->academic_sessions_id }})"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700">
                            Open
                            </button>
                        </div>
                        @endif
                    </td>

                    </tr>
                @empty
                    <tr>
                    <td colspan="8" class="py-8 text-center">
                        <div class="text-gray-500 dark:text-neutral-400">
                        <p class="text-sm">No academic sessions found</p>
                        @if ($search || $programmeTypeFilter || $statusFilter || $sortBy)
                            <p class="mt-1 text-xs text-gray-400">Try adjusting your search or filters</p>
                        @endif
                        </div>
                    </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
            </div>

            <!-- Mobile cards (below md) -->
            <div class="divide-y md:hidden" style="border-color: var(--skydash-row-border);">
            @forelse ($sessions as $session)
                @php
                $typeName = $session->programmeType->name ?? null;
                $key = strtolower($typeName ?? '');
                $untaggedHere    = $untaggedBySession[$session->academic_sessions_id] ?? 0;
                $untaggedClosing = $untaggedByProgrammeType[$session->programme_type_id] ?? 0;
                $colour = match (true) {
                    str_contains($key, 'asasi')   => 'bg-teal-100 text-teal-800 dark:bg-teal-800/30 dark:text-teal-400',
                    str_contains($key, 'diploma') => 'bg-blue-100 text-blue-800 dark:bg-blue-800/30 dark:text-blue-400',
                    str_contains($key, 'master')  => 'bg-pink-100 text-pink-800 dark:bg-pink-800/30 dark:text-pink-400',
                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-800/30 dark:text-gray-400',
                };
                @endphp

                <div wire:key="session-card-{{ $session->academic_sessions_id }}" class="px-6 py-4">

                {{-- Header: year/term + status badge --}}
                <div class="flex items-start justify-between gap-3">
                    <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-neutral-200">
                        {{ $session->academic_year ?? '—' }}
                        @if ($session->term)
                        <span class="font-normal text-gray-500 dark:text-neutral-400">· Semester {{ $session->term }}</span>
                        @endif
                    </p>
                    @if ($session->session_code)
                        <p class="mt-0.5 font-mono text-xs text-gray-500 dark:text-neutral-400">{{ $session->session_code }}</p>
                    @endif
                    </div>

                    @if ($session->status === 'Y')
                    <span class="inline-flex shrink-0 items-center gap-x-1 rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-800 dark:bg-blue-800/30 dark:text-blue-400">
                        <span class="size-1.5 rounded-full bg-blue-600"></span>
                        Current
                    </span>
                    @else
                    <span class="inline-flex shrink-0 items-center gap-x-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600 dark:bg-neutral-700 dark:text-neutral-300">
                        <span class="size-1.5 rounded-full bg-gray-400"></span>
                        Inactive
                    </span>
                    @endif
                </div>

                {{-- Programme type --}}
                <div class="mt-3">
                    @if ($typeName)
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $colour }}">
                        {{ $typeName }}
                    </span>
                    @else
                    <span class="text-xs text-gray-400 dark:text-neutral-500">— Type Not Set —</span>
                    @endif
                </div>

                {{-- Period --}}
                <div class="mt-3 flex gap-2 text-xs">
                    <span class="w-20 shrink-0 text-gray-500 dark:text-neutral-400">Period</span>
                    <span class="text-gray-800 dark:text-neutral-200">
                    {{ $session->start_date ? \Carbon\Carbon::parse($session->start_date)->format('M d, Y') : '—' }}
                    &ndash;
                    {{ $session->end_date ? \Carbon\Carbon::parse($session->end_date)->format('M d, Y') : '—' }}
                    </span>
                </div>

                {{-- Actions --}}
                <div class="mt-4 space-y-2">
                    @if ($session->status === 'Y')

                    {{-- Evaluation state + control --}}
                    <div class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2"
                        style="border-color: var(--skydash-row-border);">
                        <div class="flex items-center gap-x-2">
                        <span class="text-xs text-gray-500 dark:text-neutral-400">Evaluation</span>
                        @if ($session->evaluation_open === 'Y')
                            <span class="inline-flex items-center gap-x-1 rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800 dark:bg-green-800/30 dark:text-green-400">
                            <span class="size-1.5 rounded-full bg-green-600"></span>Open
                            </span>
                        @else
                            <span class="inline-flex items-center gap-x-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600 dark:bg-neutral-700 dark:text-neutral-300">
                            <span class="size-1.5 rounded-full bg-gray-400"></span>Closed
                            </span>
                        @endif
                        </div>

                        @if ($session->evaluation_open === 'Y')
                        <label for="close-eval-m-{{ $session->academic_sessions_id }}"
                            class="shrink-0 cursor-pointer rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-neutral-700 dark:text-neutral-400 dark:hover:bg-neutral-800">
                            Close
                        </label>
                        @else
                        <button wire:click="toggleEvaluation({{ $session->academic_sessions_id }})"
                            wire:loading.attr="disabled"
                            class="shrink-0 rounded-lg bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700">
                            Open
                        </button>
                        @endif
                    </div>

                    {{-- Close evaluation modal --}}
                    @if ($session->evaluation_open === 'Y')
                        <input type="checkbox" id="close-eval-m-{{ $session->academic_sessions_id }}" class="delete-confirm">
                        <div class="delete-confirm-modal">
                        <div class="skydash-card mx-4 max-w-lg p-6">
                            <h3 class="mb-4 text-lg font-semibold text-amber-600">Close Evaluation Period</h3>
                            <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">
                            Students under <strong>{{ $typeName ?? 'this programme type' }}</strong>
                            will no longer be able to submit evaluations for
                            <strong>{{ $session->academic_year }}{{ $session->term ? ' — Semester ' . $session->term : '' }}</strong>.
                            <br><br>
                            Submissions already recorded are kept, and lecturer reports stay available.
                            You can reopen the window at any time.
                            </p>
                            @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedHere, 'closing' => false])
                            <div class="flex gap-3">
                            <label for="close-eval-m-{{ $session->academic_sessions_id }}"
                                class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                                Cancel
                            </label>
                            <button wire:click="toggleEvaluation({{ $session->academic_sessions_id }})"
                                onclick="document.getElementById('close-eval-m-{{ $session->academic_sessions_id }}').checked = false"
                                class="skydash-btn flex-1 bg-amber-600 text-white hover:bg-amber-700">
                                Close Evaluation
                            </button>
                            </div>
                        </div>
                        </div>
                    @endif

                    @else

                    {{-- Activate --}}
                    <label for="activate-m-{{ $session->academic_sessions_id }}"
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-x-2 rounded-lg border border-green-600 px-3 py-2 text-sm font-medium text-green-700 hover:bg-green-50 dark:hover:bg-green-900/20">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Activate
                    </label>

                    <input type="checkbox" id="activate-m-{{ $session->academic_sessions_id }}" class="delete-confirm">
                  <div class="delete-confirm-modal">
                    <div class="skydash-card mx-4 w-full max-w-md p-6">
                        <h3 class="skydash-modal-title text-green-600">Activate this session?</h3>
                       <p class="skydash-modal-lead">
                            This becomes the current session for:<br>
                            <strong class="text-gray-800 dark:text-neutral-200">{{ $typeName ?? 'this programme type' }}</strong><br>
                            The existing one is deactivated.
                        </p>


                        <dl class="skydash-modal-details">
                        <dt>Year</dt>
                        <dd>{{ $session->academic_year ?? '—' }}</dd>

                        <dt>Term</dt>
                        <dd>{{ $session->term ? 'Semester ' . $session->term : '—' }}</dd>

                        <dt>Type</dt>
                        <dd>{{ $typeName ?? 'Not set' }}</dd>

                        <dt>Period</dt>
                        <dd>
                            {{ $session->start_date ? \Carbon\Carbon::parse($session->start_date)->format('M d, Y') : '—' }}
                            &ndash;
                            {{ $session->end_date ? \Carbon\Carbon::parse($session->end_date)->format('M d, Y') : '—' }}
                        </dd>
                        </dl>

                        <div class="skydash-modal-note skydash-modal-note--warning">
                        <svg class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>Evaluation stays closed until you open it.</span>
                        </div>

                            @include('livewire.admin.academic-session.partials.untagged-warning', ['count' => $untaggedClosing, 'closing' => true])
                        <div class="skydash-modal-actions">
                        <label for="activate-m-{{ $session->academic_sessions_id }}"
                            class="skydash-btn skydash-btn-secondary flex-1 cursor-pointer text-center">
                            Cancel
                        </label>
                        <button wire:click="toggleStatus({{ $session->academic_sessions_id }})"
                            onclick="document.getElementById('activate-m-{{ $session->academic_sessions_id }}').checked = false"
                            class="skydash-btn flex-1 bg-green-600 text-white hover:bg-green-700">
                            Activate
                        </button>
                        </div>
                    </div>
                    </div>

                    @endif
                </div>

                </div>
            @empty
                <div class="px-6 py-8 text-center text-gray-500 dark:text-neutral-400">
                <p class="text-sm">No academic sessions found</p>
                @if ($search || $programmeTypeFilter || $statusFilter || $sortBy)
                    <p class="mt-1 text-xs text-gray-400">Try adjusting your search or filters</p>
                @endif
                </div>
            @endforelse
            </div>

            <!-- Footer -->
            <div class="grid gap-3 border-t border-gray-200 px-6 py-4 md:flex md:items-center md:justify-between dark:border-neutral-700">
              <div>
                <p class="text-sm text-gray-600 dark:text-neutral-400">
                  @if ($sessions->total() > 0)
                    Showing
                    <span class="ml-1 font-semibold text-gray-800 dark:text-neutral-200">{{ $sessions->firstItem() }}</span>
                    <span class="mx-1">to</span>
                    <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $sessions->lastItem() }}</span>
                    <span class="mx-1">of</span>
                    <span class="font-semibold text-gray-800 dark:text-neutral-200">{{ $sessions->total() }}</span>
                    <span class="ml-1">results</span>
                    @if ($search)
                      <span class="text-gray-500">for "{{ $search }}"</span>
                    @endif
                  @else
                    No results to display
                  @endif
                </p>
              </div>
              <div class="[&_p]:!hidden">
                {{ $sessions->links() }}
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>
