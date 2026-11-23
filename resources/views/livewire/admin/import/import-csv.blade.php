<div>
  <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Data Import → Import Reference Data. Flux free components only:
         one card per step (Flux free has no accordion), Flux file input (no Pro dropzone).
         Every wire:model / wire:click target is the same as before the redesign. --}}

    <div>
      <flux:heading size="xl" level="1" class="font-serif">Import Reference Data</flux:heading>
      <flux:text class="mt-1">
        Upload CSV files in order: each step depends on the ones above it. Header row required,
        exact column names, comma-separated. Nothing is ever deleted.
      </flux:text>
    </div>

    {{-- ==================================================== 1. FACULTY --}}
    <x-import.step number="1" title="Faculty" columns="faculty_code, faculty_name">
      <x-slot:description>
        Existing faculties are matched on <code class="font-mono">faculty_code</code> and updated; new codes are added.
      </x-slot:description>

      @if (! $facultyShowPreview)
        <x-import.upload model="facultyFile" template="faculty">
          faculty_code,faculty_name
          S7,FACULTY OF EDUCATION
          S8,FACULTY OF COMPUTING
        </x-import.upload>
      @endif

      <x-import.errors :rows="$facultyErrors" :keys="['faculty_code']" />

      @if ($facultyShowPreview && ! empty($facultyRows))
        <div class="space-y-3">
          <flux:heading>{{ count($facultyRows) }} faculty row(s) ready to import</flux:heading>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Row</flux:table.column>
                <flux:table.column>Faculty code</flux:table.column>
                <flux:table.column>Faculty name</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach (array_slice($facultyRows, 0, 10) as $row)
                  <flux:table.row>
                    <flux:table.cell>{{ $row['row_number'] }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $row['faculty_code'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['faculty_name'] }}</flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
          @if (count($facultyRows) > 10)
            <flux:text class="text-xs">… and {{ count($facultyRows) - 10 }} more rows.</flux:text>
          @endif
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importFaculty" wire:loading.attr="disabled" wire:target="importFaculty">
            Import {{ count($facultyRows) }} faculty
          </flux:button>
          <flux:button variant="ghost" wire:click="$set('facultyShowPreview', false)">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 2. DEPARTMENT --}}
    <x-import.step number="2" title="Department" columns="department_code, department_name, faculty_code" needs="step 1">
      <x-slot:description>
        Matched on <code class="font-mono">department_code</code> and updated; new codes are added.
        Every department must belong to an existing faculty.
      </x-slot:description>

      @if (! $departmentShowPreview)
        <x-import.upload model="departmentFile" template="department">
          department_code,department_name,faculty_code
          JPA,JABATAN PERAKAUNAN,S7
          JEK,JABATAN EKONOMI & KEWANGAN,S7
        </x-import.upload>
      @endif

      <x-import.errors :rows="$departmentErrors" :keys="['department_code']" />

      @if ($departmentShowPreview && ! empty($departmentRows))
        <div class="space-y-3">
          <flux:heading>
            {{ count($departmentRows) }} row(s) ready:
            {{ collect($departmentRows)->where('is_new', true)->count() }} new,
            {{ collect($departmentRows)->where('is_new', false)->count() }} to update
          </flux:heading>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Row</flux:table.column>
                <flux:table.column>Code</flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Faculty</flux:table.column>
                <flux:table.column>Status</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach (array_slice($departmentRows, 0, 10) as $row)
                  <flux:table.row>
                    <flux:table.cell>{{ $row['row_number'] }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $row['department_code'] }}</flux:table.cell>
                    <flux:table.cell class="whitespace-normal">{{ $row['department_name'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['faculty_code'] }}</flux:table.cell>
                    <flux:table.cell><x-import.status :new="$row['is_new']" /></flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
          @if (count($departmentRows) > 10)
            <flux:text class="text-xs">… and {{ count($departmentRows) - 10 }} more rows.</flux:text>
          @endif
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importDepartment" wire:loading.attr="disabled" wire:target="importDepartment">
            Import {{ count($departmentRows) }} department(s)
          </flux:button>
          <flux:button variant="ghost" wire:click="$set('departmentShowPreview', false)">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 3. PROGRAMME --}}
    <x-import.step number="3" title="Programme" columns="programme_code, programme_name, level, faculty_code, programme_type_name" needs="step 1">
      @if (! $programmeShowPreview)
        <x-import.upload model="programmeFile" template="programme">
          programme_code,programme_name,level,faculty_code,programme_type_name
          BE02,IJAZAH SARJANA MUDA PENDIDIKAN ISLAM DENGAN MULTIMEDIA (KEPUJIAN),Ijazah Sarjana Muda,S7,Diploma & Ijazah Sarjana Muda (Sepenuh Masa)
        </x-import.upload>
      @endif

      <x-import.errors :rows="$programmeErrors" :keys="['programme_code']" />

      @if ($programmeShowPreview && ! empty($programmeRows))
        <div class="space-y-3">
          <flux:heading>{{ count($programmeRows) }} programme row(s) ready to import</flux:heading>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Code</flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Level</flux:table.column>
                <flux:table.column>Faculty</flux:table.column>
                <flux:table.column>Status</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach (array_slice($programmeRows, 0, 10) as $row)
                  <flux:table.row>
                    <flux:table.cell variant="strong">{{ $row['programme_code'] }}</flux:table.cell>
                    <flux:table.cell class="whitespace-normal">{{ $row['programme_name'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['level'] ?: '—' }}</flux:table.cell>
                    <flux:table.cell>{{ $row['faculty_code'] }}</flux:table.cell>
                    <flux:table.cell><x-import.status :new="$row['is_new']" /></flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
          @if (count($programmeRows) > 10)
            <flux:text class="text-xs">… and {{ count($programmeRows) - 10 }} more rows.</flux:text>
          @endif
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importProgramme" wire:loading.attr="disabled" wire:target="importProgramme">
            Import {{ count($programmeRows) }} programme(s)
          </flux:button>
          <flux:button variant="ghost" wire:click="$set('programmeShowPreview', false)">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 4. COURSE --}}
    <x-import.step number="4" title="Course" columns="course_code, course_name, credit_hours">
      @if (! $courseShowPreview)
        <x-import.upload model="courseFile" template="course">
          course_code,course_name,credit_hours
          PBIM3073,PEDAGOGI PENDIDIKAN ISLAM I,3
        </x-import.upload>
      @endif

      <x-import.errors :rows="$courseErrors" :keys="['course_code']" />

      @if ($courseShowPreview)
        <div class="space-y-3">
          <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <flux:heading>{{ $courseValidCount }} valid row(s) ready</flux:heading>
            <flux:text class="text-sm">
              {{ $courseNewCount }} new, {{ $courseValidCount - $courseNewCount }} will be updated
            </flux:text>
          </div>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Code</flux:table.column>
                <flux:table.column>Name</flux:table.column>
                <flux:table.column>Credit hours</flux:table.column>
                <flux:table.column>Status</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach ($coursePreview as $row)
                  <flux:table.row>
                    <flux:table.cell variant="strong">{{ $row['course_code'] }}</flux:table.cell>
                    <flux:table.cell class="whitespace-normal">{{ $row['course_name'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['credit_hours'] ?: '—' }}</flux:table.cell>
                    <flux:table.cell><x-import.status :new="$row['is_new']" /></flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
          @if ($courseValidCount > count($coursePreview))
            <flux:text class="text-xs">Showing first {{ count($coursePreview) }} of {{ $courseValidCount }} rows.</flux:text>
          @endif
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importCourse" wire:loading.attr="disabled" wire:target="importCourse">
            Import {{ $courseValidCount }} course(s)
          </flux:button>
          <flux:button variant="ghost" wire:click="$set('courseShowPreview', false)">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 5. COURSE → PROGRAMME LINKS --}}
    <x-import.step number="5" title="Course → programme links" columns="course_code, programme_code (one row per link)" needs="steps 3 & 4">
      @if (! $linkShowPreview)
        <x-import.upload model="linkFile" template="course_programme">
          course_code,programme_code
          PBIM3073,BE02
          PBIM3073,MS39
        </x-import.upload>
      @endif

      <x-import.errors :rows="$linkErrors" :total="$linkErrorCount" :keys="['course_code', 'programme_code']" separator=" → " />

      @if ($linkShowPreview && $linkValidCount > 0)
        <div class="space-y-3">
          <flux:heading>
            {{ number_format($linkValidCount) }} link(s) ready:
            {{ number_format($linkNewCount) }} new,
            {{ number_format($linkValidCount - $linkNewCount) }} already linked
          </flux:heading>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Course</flux:table.column>
                <flux:table.column>Programme</flux:table.column>
                <flux:table.column>Status</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach ($linkPreview as $row)
                  <flux:table.row>
                    <flux:table.cell variant="strong">{{ $row['course_code'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['programme_code'] }}</flux:table.cell>
                    <flux:table.cell><x-import.status :new="$row['is_new']" existing="Exists" /></flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importLink" wire:loading.attr="disabled" wire:target="importLink">
            Import {{ number_format($linkValidCount) }} link(s)
          </flux:button>
          <flux:button variant="ghost" wire:click="cancelLink">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 6. ACADEMIC SESSION --}}
    <x-import.step number="6" title="Academic session"
      columns="session_code, academic_year, term, programme_type_name, start_date, end_date, pdp_start_date, pdp_end_date">
      @if (! $sessionShowPreview)
        <x-import.upload model="sessionFile" template="academic_session">
          session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date
          1271,2026/2027,1,"Diploma & Ijazah Sarjana Muda (Sepenuh Masa)",2026-09-01,2027-01-31,2026-09-15,2026-12-20
        </x-import.upload>
      @endif

      <x-import.errors :rows="$sessionErrors" :keys="['session_code']" />

      @if ($sessionShowPreview && ! empty($sessionRows))
        <div class="space-y-3">
          <flux:heading>
            {{ count($sessionRows) }} row(s) ready:
            {{ collect($sessionRows)->where('is_new', true)->count() }} new,
            {{ collect($sessionRows)->where('is_new', false)->count() }} to update
          </flux:heading>
          <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
            <flux:table>
              <flux:table.columns>
                <flux:table.column>Code</flux:table.column>
                <flux:table.column>Year</flux:table.column>
                <flux:table.column>Term</flux:table.column>
                <flux:table.column>Type</flux:table.column>
                <flux:table.column>Session dates</flux:table.column>
                <flux:table.column>P&amp;P period</flux:table.column>
                <flux:table.column>Status</flux:table.column>
              </flux:table.columns>
              <flux:table.rows>
                @foreach (array_slice($sessionRows, 0, 10) as $row)
                  <flux:table.row>
                    <flux:table.cell variant="strong">{{ $row['session_code'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['academic_year'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['term'] }}</flux:table.cell>
                    <flux:table.cell class="whitespace-normal">{{ $row['programme_type_name'] }}</flux:table.cell>
                    <flux:table.cell>{{ $row['start_date'] ?: '—' }} → {{ $row['end_date'] ?: '—' }}</flux:table.cell>
                    <flux:table.cell>{{ $row['pdp_start_date'] ?: '—' }} → {{ $row['pdp_end_date'] ?: '—' }}</flux:table.cell>
                    <flux:table.cell><x-import.status :new="$row['is_new']" /></flux:table.cell>
                  </flux:table.row>
                @endforeach
              </flux:table.rows>
            </flux:table>
          </div>
          @if (count($sessionRows) > 10)
            <flux:text class="text-xs">… and {{ count($sessionRows) - 10 }} more rows.</flux:text>
          @endif
        </div>

        <div class="flex gap-2">
          <flux:button variant="primary" icon="arrow-up-tray" wire:click="importSession" wire:loading.attr="disabled" wire:target="importSession">
            Import {{ count($sessionRows) }} session(s)
          </flux:button>
          <flux:button variant="ghost" wire:click="$set('sessionShowPreview', false)">Cancel</flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 7. ENROLMENT --}}
    <x-import.step number="7" title="Enrolment & teaching assignments" needs="steps 1–6"
      columns="session_code, course_code, staff_number, lecturer_name, lecturer_faculty_code, matric_number, student_name, programme_code, lecturer_department_code">
      <x-slot:description>
        One row per student–lecturer pairing (the e-Campus export). Creates missing students and lecturers and adds
        what is not there yet. Nothing already in the system is removed or overwritten.
      </x-slot:description>

      @if (! $enrollShowPreview)
        <x-import.upload model="enrollFile" template="enrollment" max="20 MB">
          session_code,course_code,staff_number,lecturer_name,lecturer_faculty_code,matric_number,student_name,programme_code,lecturer_department_code
          1271,PBIM3073,1454,KAMARULNIZAM BIN SANI,S7,23BE02223,NURUL SYAFIQAH BINTI OTHMAN,BE02,JPA
        </x-import.upload>
      @else
        {{-- Every row of the file is in exactly one of these three. --}}
        <div class="grid gap-4 sm:grid-cols-3">
          <x-stat-card tone="brand" label="To add">
            <x-slot:icon><flux:icon.plus-circle variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($enrollNewRowCount) }}
            <x-slot:hint>Row(s) that bring something new</x-slot:hint>
          </x-stat-card>

          <x-stat-card tone="muted" label="Already up to date">
            <x-slot:icon><flux:icon.check-circle variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($enrollUnchangedRowCount) }}
            <x-slot:hint>
              Row(s) already in the system{{ $enrollDuplicateRowCount > 0 ? ' · ' . number_format($enrollDuplicateRowCount) . ' repeated in this file' : '' }}
            </x-slot:hint>
          </x-stat-card>

          <x-stat-card :tone="$enrollErrorCount > 0 ? 'danger' : 'muted'" label="Rejected">
            <x-slot:icon><flux:icon.x-circle variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($enrollErrorCount) }}
            <x-slot:hint>Row(s) that cannot be imported</x-slot:hint>
          </x-stat-card>
        </div>

        {{-- What exactly would be created / updated, per record type. --}}
        @if (! empty($enrollStats) && $enrollValidCount > 0)
          <div class="space-y-2">
            <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
              <flux:table>
                <flux:table.columns>
                  <flux:table.column>Records</flux:table.column>
                  <flux:table.column align="end">New</flux:table.column>
                  <flux:table.column align="end">Updated</flux:table.column>
                  <flux:table.column align="end">Unchanged</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                  @foreach ([
                    'students'    => 'Students',
                    'lecturers'   => 'Lecturers',
                    'assignments' => 'Teaching assignments',
                    'enrollments' => 'Subject enrolments',
                    'pairings'    => 'Student ↔ lecturer pairings',
                  ] as $key => $label)
                    <flux:table.row>
                      <flux:table.cell variant="strong">{{ $label }}</flux:table.cell>
                      <flux:table.cell align="end">{{ number_format($enrollStats[$key]['new'] ?? 0) }}</flux:table.cell>
                      <flux:table.cell align="end">{{ number_format($enrollStats[$key]['updated'] ?? 0) }}</flux:table.cell>
                      <flux:table.cell align="end">{{ number_format($enrollStats[$key]['unchanged'] ?? 0) }}</flux:table.cell>
                    </flux:table.row>
                  @endforeach
                </flux:table.rows>
              </flux:table>
            </div>
            <flux:text class="text-xs">
              "Updated" is a lecturer who already exists but had no faculty; it is filled in from this file.
              Existing students, names, emails and departments are never changed by this import.
            </flux:text>
          </div>
        @endif
      @endif

      {{-- Why rows were rejected: the codes that are missing from the system. --}}
      @if (! empty($enrollMissing))
        <flux:callout variant="warning" icon="exclamation-triangle">
          <flux:callout.heading>Not found in the system</flux:callout.heading>
          <flux:callout.text>Add these first, then upload the file again. Rows that use them were rejected.</flux:callout.text>

          <div class="mt-3 space-y-3">
            @foreach ($enrollMissing as $group)
              <div>
                <flux:text class="text-sm font-medium text-zinc-800 dark:text-white">
                  {{ $group['title'] }}
                  <span class="font-normal text-zinc-500 dark:text-zinc-400">
                    · {{ number_format($group['distinct']) }} code(s) · {{ number_format($group['rows']) }} row(s)
                  </span>
                </flux:text>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                  @foreach ($group['items'] as $item)
                    <flux:badge size="sm" color="amber">{{ $item['label'] }} ×{{ number_format($item['rows']) }}</flux:badge>
                  @endforeach
                  @if ($group['distinct'] > count($group['items']))
                    <flux:badge size="sm" color="zinc">… and {{ number_format($group['distinct'] - count($group['items'])) }} more</flux:badge>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </flux:callout>
      @endif

      {{-- Every rejected row with its reason (first 100). --}}
      <x-import.errors :rows="$enrollErrors" :total="$enrollErrorCount" verb="rejected" :keys="['matric_number', 'course_code', 'staff_number']" />

      @if ($enrollShowPreview)
        @if (! empty($enrollPreview))
          <div class="space-y-2">
            <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
              <flux:table>
                <flux:table.columns>
                  <flux:table.column>Row</flux:table.column>
                  <flux:table.column>Session</flux:table.column>
                  <flux:table.column>Course</flux:table.column>
                  <flux:table.column>Lecturer</flux:table.column>
                  <flux:table.column>Student</flux:table.column>
                  <flux:table.column>Programme</flux:table.column>
                  <flux:table.column>Will add</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                  @foreach ($enrollPreview as $row)
                    <flux:table.row>
                      <flux:table.cell>{{ $row['row'] }}</flux:table.cell>
                      <flux:table.cell>{{ $row['session_code'] }}</flux:table.cell>
                      <flux:table.cell variant="strong">{{ $row['course_code'] }}</flux:table.cell>
                      <flux:table.cell class="whitespace-normal">
                        <div>{{ $row['lecturer_name'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $row['staff_number'] }}</div>
                      </flux:table.cell>
                      <flux:table.cell class="whitespace-normal">
                        <div>{{ $row['student_name'] }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $row['matric_number'] }}</div>
                      </flux:table.cell>
                      <flux:table.cell>{{ $row['programme_code'] }}</flux:table.cell>
                      <flux:table.cell class="whitespace-normal text-xs">{{ $row['adds'] }}</flux:table.cell>
                    </flux:table.row>
                  @endforeach
                </flux:table.rows>
              </flux:table>
            </div>
            @if ($enrollNewRowCount > count($enrollPreview))
              <flux:text class="text-xs">… and {{ number_format($enrollNewRowCount - count($enrollPreview)) }} more.</flux:text>
            @endif
          </div>
        @endif

        <div class="flex gap-2">
          @if ($enrollNewRowCount > 0)
            <flux:button variant="primary" icon="arrow-up-tray" wire:click="importEnroll" wire:loading.attr="disabled" wire:target="importEnroll">
              Import {{ number_format($enrollNewRowCount) }} row(s)
            </flux:button>
          @endif
          <flux:button variant="ghost" wire:click="cancelEnroll">
            {{ $enrollNewRowCount > 0 ? 'Cancel' : 'Close' }}
          </flux:button>
        </div>
      @endif
    </x-import.step>

    {{-- ==================================================== 8. EMAIL (LOGIN) --}}
    <x-import.step number="8" title="Email" columns="type, identifier, email" needs="step 7">
      <x-slot:description>
        Where sign-in verification codes are sent. Updates existing students and lecturers only,
        matched on matric / staff number. Never creates accounts.
      </x-slot:description>

      {{-- Who still cannot receive a code. --}}
      @if ($lecturersWithoutEmail > 0 || $studentsWithoutEmail > 0)
        <flux:callout variant="warning" icon="envelope">
          <flux:callout.text>
            Without email (cannot activate their account):
            <strong>{{ number_format($lecturersWithoutEmail) }}</strong> lecturer(s),
            <strong>{{ number_format($studentsWithoutEmail) }}</strong> student(s).
          </flux:callout.text>
        </flux:callout>
      @endif

      @if (! $emailShowPreview)
        <x-import.upload model="emailFile" template="email">
          type,identifier,email
          lecturer,1454,someone@uis.edu.my
          student,2552001,2552001@undergrad.uis.edu.my
        </x-import.upload>
      @else
        <div class="grid gap-4 sm:grid-cols-3">
          <x-stat-card tone="brand" label="To update">
            <x-slot:icon><flux:icon.envelope variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($emailUpdateCount) }}
          </x-stat-card>

          <x-stat-card tone="muted" label="Unchanged">
            <x-slot:icon><flux:icon.check-circle variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($emailUnchangedCount) }}
          </x-stat-card>

          <x-stat-card :tone="$emailErrorCount > 0 ? 'danger' : 'muted'" label="Rejected">
            <x-slot:icon><flux:icon.x-circle variant="mini" class="size-4" /></x-slot:icon>
            {{ number_format($emailErrorCount) }}
          </x-stat-card>
        </div>
      @endif

      <x-import.errors :rows="$emailErrors" :total="$emailErrorCount" verb="rejected" :keys="['type', 'identifier', 'email']" />

      @if ($emailShowPreview)
        @if (! empty($emailPreview))
          <div class="space-y-2">
            <div class="table-brand overflow-hidden rounded-lg border border-zinc-200 dark:border-white/10">
              <flux:table>
                <flux:table.columns>
                  <flux:table.column>Row</flux:table.column>
                  <flux:table.column>Type</flux:table.column>
                  <flux:table.column>Identifier</flux:table.column>
                  <flux:table.column>Current</flux:table.column>
                  <flux:table.column>New email</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                  @foreach ($emailPreview as $row)
                    <flux:table.row>
                      <flux:table.cell>{{ $row['row'] }}</flux:table.cell>
                      <flux:table.cell>{{ ucfirst($row['type']) }}</flux:table.cell>
                      <flux:table.cell variant="strong">{{ $row['identifier'] }}</flux:table.cell>
                      <flux:table.cell>{{ $row['current'] ?? '—' }}</flux:table.cell>
                      <flux:table.cell>{{ $row['email'] }}</flux:table.cell>
                    </flux:table.row>
                  @endforeach
                </flux:table.rows>
              </flux:table>
            </div>
            @if ($emailUpdateCount > count($emailPreview))
              <flux:text class="text-xs">… and {{ $emailUpdateCount - count($emailPreview) }} more.</flux:text>
            @endif
          </div>
        @endif

        <div class="flex gap-2">
          @if ($emailUpdateCount > 0)
            <flux:button variant="primary" icon="arrow-up-tray" wire:click="importEmail" wire:loading.attr="disabled" wire:target="importEmail">
              Update {{ number_format($emailUpdateCount) }} email(s)
            </flux:button>
          @endif
          <flux:button variant="ghost" wire:click="cancelEmail">
            {{ $emailUpdateCount > 0 ? 'Cancel' : 'Close' }}
          </flux:button>
        </div>
      @endif
    </x-import.step>
  </div>
</div>
