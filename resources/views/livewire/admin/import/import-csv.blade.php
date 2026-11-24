<div>
  <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
    {{-- Admin → Data Import → Import Reference Data. Flux free components only:
         one card per step (Flux free has no accordion), Flux file input (no Pro dropzone).
         Every wire:model / wire:click target is the same as before the redesign. --}}

    <div>
      <flux:heading size="xl" level="1" class="font-serif">Import Reference Data</flux:heading>
      <flux:text class="mt-1">
        Upload CSV files in order: each step depends on the ones above it. Header row required,
        exact column names, comma-separated. Steps 1–6 never delete anything.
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

    {{-- ==================================================== E-CAMPUS (WEEK 11) --}}
    <div class="pt-4">
      <flux:heading size="lg" level="2">e-Campus students and lecturers</flux:heading>
      <flux:text class="mt-1">
        For students who are not in CLiC. Same rules as <a href="{{ route('admin.import.clic') }}" class="underline" wire:navigate>Fetch from CLiC</a>:
        students get an account and choose their own lecturers. Upload students first, then lecturers.
        Missing course, programme or session? Add it in steps 3–6, then upload the file again.
      </flux:text>
    </div>

    <flux:card class="space-y-3">
      <flux:field>
        <flux:label>Session</flux:label>
        {{-- .live: changing the session must clear both previews at once — a preview belongs to its session. --}}
        <flux:select wire:model.live="ecampusSession" placeholder="Choose the session…" class="max-w-sm">
          @foreach ($this->ecampusSessions as $s)
            <flux:select.option value="{{ $s->session_code }}">
              {{ $s->session_code }} · {{ $s->academic_year }} term {{ $s->term }}{{ $s->active ? '' : ' (not active)' }}
            </flux:select.option>
          @endforeach
        </flux:select>
        <flux:description>Both files go into this session. A <span class="font-mono">session_code</span> column in a file is only checked against it.</flux:description>
        <flux:error name="ecampusSession" />
      </flux:field>

      @if ($lecturersWithoutEmail > 0 || $studentsWithoutEmail > 0)
        <flux:callout variant="warning" icon="envelope">
          <flux:callout.text>
            Without email (cannot receive a sign-in code):
            <strong>{{ number_format($studentsWithoutEmail) }}</strong> student(s),
            <strong>{{ number_format($lecturersWithoutEmail) }}</strong> lecturer(s).
            Add the email to the file and upload it again to fill it in.
          </flux:callout.text>
        </flux:callout>
      @endif
    </flux:card>

    {{-- ==================================================== 7. E-CAMPUS STUDENTS --}}
    <x-import.step number="7" title="e-Campus students" needs="steps 3–6"
      columns="matric_no, full_name, email, programme_code, course_code · optional: status, session_code">
      <x-slot:description>
        One row per student per course. Students in the file are added or updated and enrolled under the session row of
        their programme type. A course a student in the file no longer has is removed, unless it was already evaluated.
        Students not in the file are never touched, and nobody is signed out.
      </x-slot:description>

      @if (! $studentShowPreview)
        <x-import.upload model="studentFile" template="ecampus_student" max="20 MB">
          matric_no,full_name,email,programme_code,course_code
          2552001,NURUL SYAFIQAH BINTI OTHMAN,2552001@student.uis.edu.my,BE02,PBIM3073
          2552001,NURUL SYAFIQAH BINTI OTHMAN,2552001@student.uis.edu.my,BE02,PBIM3083
        </x-import.upload>
      @endif

      @if ($studentFileError)
        <flux:callout variant="danger" icon="x-circle" heading="The file was not read">
          <flux:callout.text>{{ $studentFileError }}</flux:callout.text>
        </flux:callout>
      @endif

      @if ($studentShowPreview)
        <x-import.report :sections="$this->studentReport" />

        @php($studentChanges = collect($studentSummary)->sum(fn ($s) => $s['new'] + $s['updated'] + ($s['removed'] ?? 0)))
        <div class="flex gap-2">
          @if ($studentChanges > 0)
            <flux:button variant="primary" icon="arrow-up-tray" wire:click="importStudents" wire:loading.attr="disabled" wire:target="importStudents">
              Import {{ number_format($studentChanges) }} change(s)
            </flux:button>
          @endif
          <flux:button variant="ghost" wire:click="cancelStudents">{{ $studentChanges > 0 ? 'Cancel' : 'Close' }}</flux:button>
        </div>
        <flux:text class="text-xs">The preview never changes SP3 — only Import does, exactly as shown above.</flux:text>
      @endif
    </x-import.step>

    {{-- ==================================================== 8. E-CAMPUS LECTURERS --}}
    <x-import.step number="8" title="e-Campus lecturers" needs="step 7 for course suggestions"
      columns="staff_no, full_name, email, faculty_code, course_code · optional: session_code">
      <x-slot:description>
        Lecturers who teach e-Campus students. Everyone in the file is recorded as teaching in the session, so students
        can find them by name; a <span class="font-mono">course_code</span> also makes them a suggestion for that course.
        Lecturers already in SP3 keep their name; email and faculty are only filled in when SP3 has none. Nothing is removed.
      </x-slot:description>

      @if (! $lecturerShowPreview)
        <x-import.upload model="lecturerFile" template="ecampus_lecturer" max="5 MB">
          staff_no,full_name,email,faculty_code,course_code
          1454,KAMARULNIZAM BIN SANI,kamarul@uis.edu.my,S7,PBIM3073
          2087,AMINAH BINTI YUSOF,aminah@uis.edu.my,S2,
        </x-import.upload>
      @endif

      @if ($lecturerFileError)
        <flux:callout variant="danger" icon="x-circle" heading="The file was not read">
          <flux:callout.text>{{ $lecturerFileError }}</flux:callout.text>
        </flux:callout>
      @endif

      @if ($lecturerShowPreview)
        <x-import.report :sections="$this->lecturerReport" />

        @php($lecturerChanges = collect($lecturerSummary)->sum(fn ($s) => $s['new'] + $s['updated']))
        <div class="flex gap-2">
          @if ($lecturerChanges > 0)
            <flux:button variant="primary" icon="arrow-up-tray" wire:click="importLecturers" wire:loading.attr="disabled" wire:target="importLecturers">
              Import {{ number_format($lecturerChanges) }} change(s)
            </flux:button>
          @endif
          <flux:button variant="ghost" wire:click="cancelLecturers">{{ $lecturerChanges > 0 ? 'Cancel' : 'Close' }}</flux:button>
        </div>
        <flux:text class="text-xs">The preview never changes SP3 — only Import does, exactly as shown above.</flux:text>
      @endif
    </x-import.step>
  </div>
</div>
