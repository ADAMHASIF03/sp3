<?php

namespace App\Livewire\Admin\Import;

use App\Models\Faculty;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Title;
use Flux\Flux;
use App\Models\Programme;
use App\Models\ProgrammeType;
use App\Models\Course;
use App\Models\AcademicSession;
use App\Models\User;
use App\Models\Student;
use App\Models\Lecturer;
use App\Models\Teaching_Assigment;
use App\Models\Subject_Enrollment;
use App\Models\StudentLecturerAssignment;
use App\Models\Department;
use App\Support\StaffNumber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;


#[Title('Admin | Import Reference Data')]
class ImportCsv extends Component
{
    use WithFileUploads;

    // --- Faculty section ---
    public $facultyFile;
    public $facultyRows = [];          // parsed, valid rows for preview
    public $facultyErrors = [];        // rows that failed validation
    public $facultyShowPreview = false;

    // --- Programme section ---
    public $programmeFile;
    public $programmeRows = [];
    public $programmeErrors = [];
    public $programmeShowPreview = false;

    // --- Course-Programme link section ---
    public $linkFile;
    public $linkRows = [];
    public $linkErrors = [];
    public $linkShowPreview = false;
    #[Locked] public ?string $linkCacheKey = null;
    public array $linkPreview = [];
    public int $linkValidCount = 0;
    public int $linkNewCount = 0;

    // --- Course section ---
    public $courseFile;
    public $courseRows = [];
    public $courseErrors = [];
    public $courseShowPreview = false;

    #[Locked] public ?string $courseCacheKey = null;
    public array $coursePreview = [];   // first 50 only
    public int $courseValidCount = 0;
    public int $courseNewCount = 0;
    public int $linkErrorCount = 0;

    // --- Academic Session section ---
    public $sessionFile;
    public $sessionRows = [];
    public $sessionErrors = [];
    public $sessionShowPreview = false;

    // --- Enrollment section ---
    // Same approach as the email section: valid rows live in a storage file
    // (enrollCacheKey), never in public properties — a term's file can be tens of
    // thousands of rows. Only counts and a few sample rows reach the browser.
    public $enrollFile;
    #[Locked] public ?string $enrollCacheKey = null;
    public bool $enrollShowPreview = false;
    public array $enrollPreview = [];       // first 10 rows that will add something
    public array $enrollErrors = [];        // first 100 rejected rows
    public array $enrollMissing = [];       // codes that were not found, most frequent first
    public array $enrollStats = [];         // record type => ['new', 'updated', 'unchanged']
    public int $enrollValidCount = 0;       // rows that passed validation
    public int $enrollNewRowCount = 0;      // ... of which add something
    public int $enrollUnchangedRowCount = 0; // ... of which are already in the database
    public int $enrollDuplicateRowCount = 0; // ... of which repeat an earlier row of the file
    public int $enrollErrorCount = 0;

    // --- Department section ---
    public $departmentFile;
    public $departmentRows = [];
    public $departmentErrors = [];
    public $departmentShowPreview = false;

    // --- Email (login) section ---
    // Parsed rows live in a storage file (emailCacheKey), not in public properties:
    // ~3,000 rows would otherwise be serialised to the browser on every request.
    public $emailFile;
    #[Locked] public ?string $emailCacheKey = null;
    public bool $emailShowPreview = false;
    public array $emailPreview = [];      // first 10 rows to update
    public array $emailErrors = [];       // first 100 rejected rows
    public int $emailUpdateCount = 0;
    public int $emailUnchangedCount = 0;
    public int $emailErrorCount = 0;


    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updatedFacultyFile()
    {
        $this->validate([
            'facultyFile' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $this->parseFaculty();
    }

    private function readCsv(string $path): \Generator
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return;
        }

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                return;
            }

            // Excel / HeidiSQL exports often start with a UTF-8 BOM, which would
            // otherwise glue itself to the first column name ("\u{FEFF}type").
            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);

            // Accept comma, semicolon or tab — whichever the header uses most.
            $delimiter = collect([',', ';', "\t"])
                ->sortByDesc(fn ($d) => substr_count($firstLine, $d))
                ->first();

            $header = str_getcsv(rtrim($firstLine, "\r\n"), $delimiter);
            $idx    = array_flip(array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\"'")), $header));

            $lineNumber = 1;

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;
                yield $lineNumber => ['row' => $row, 'idx' => $idx];
            }
        } finally {
            fclose($handle);
        }
    }
    /**
     * Guards against the same key appearing more than once in one CSV.
     *
     * Returns null the first time a key is seen, 'same' when a later row repeats it
     * with identical values (safe to skip), or an error message when the key repeats
     * with different values (ambiguous — the admin must decide which row is right).
     *
     * @param  array<string, array{row:int, sig:string}>  $seen
     * @param  array<int, string>  $fields  the columns that must match for a repeat to count as identical
     */
    private function checkRepeat(array &$seen, string $key, array $data, array $fields, string $label): ?string
    {
        $sig = implode("\x1F", array_map(fn ($f) => $this->normalizeKey((string) ($data[$f] ?? '')), $fields));

        if (! isset($seen[$key])) {
            $seen[$key] = ['row' => $data['row_number'], 'sig' => $sig];
            return null;
        }

        if ($seen[$key]['sig'] === $sig) {
            return 'same';
        }

        return "Same {$label} as row {$seen[$key]['row']} but with different values — keep only one of them";
    }

    private function repeatNote(int $count): string
    {
        return $count > 0 ? " ({$count} repeated row(s) skipped)" : '';
    }

    private function parseFaculty()
    {
        $this->facultyRows = [];
        $this->facultyErrors = [];
        $seen = [];
        $repeats = 0;

        $path = $this->facultyFile->getRealPath();
        $csv = array_map('str_getcsv', file($path));
        $header = array_shift($csv);   // remove header row

        foreach ($csv as $index => $row) {
            $rowNumber = $index + 2;   // +2: header removed, 0-indexed

            // skip fully empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            $data = [
                'faculty_code' => trim($row[0] ?? ''),
                'faculty_name' => trim($row[1] ?? ''),
                'row_number'   => $rowNumber,
            ];

            $errors = [];
            if ($data['faculty_code'] === '') {
                $errors[] = 'Faculty code is required';
            }
            if ($data['faculty_name'] === '') {
                $errors[] = 'Faculty name is required';
            }

            if (empty($errors)) {
                $repeat = $this->checkRepeat($seen, $this->normalizeKey($data['faculty_code']), $data, ['faculty_name'], 'faculty code');
                if ($repeat === 'same') { $repeats++; continue; }
                if ($repeat !== null) $errors[] = $repeat;
            }

            if (empty($errors)) {
                $this->facultyRows[] = $data;
            } else {
                $this->facultyErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
            }
        }

        if (count($this->facultyRows) > 0) {
            $this->facultyShowPreview = true;
            Flux::toast(variant: 'success', text: count($this->facultyRows) . ' valid faculty rows found.' . $this->repeatNote($repeats));
        }
        if (count($this->facultyErrors) > 0) {
            Flux::toast(variant: 'warning', text: count($this->facultyErrors) . ' rows have errors.');
        }
    }

    public function importFaculty()
    {
        if (empty($this->facultyRows)) {
            Flux::toast(variant: 'danger', text: 'No valid rows to import.');
            return;
        }

        $created = 0;
        $updated = 0;

        try {
            DB::transaction(function () use (&$created, &$updated) {
                foreach ($this->facultyRows as $row) {
                    $faculty = Faculty::updateOrCreate(
                        ['faculty_code' => $row['faculty_code']],   // match on this
                        ['faculty_name' => $row['faculty_name']]    // update/set this
                    );

                    $faculty->wasRecentlyCreated ? $created++ : $updated++;
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            logger()->warning('Faculty import rolled back', ['error' => $e->getMessage()]);
            Flux::toast(variant: 'danger', text: 'Import cancelled and nothing was saved: a faculty code clashes with an existing record. Re-upload the file to see the current data.');
            return;
        }

        Flux::toast(variant: 'success', text: "Faculty import done: {$created} created, {$updated} updated.");
        $this->reset(['facultyFile', 'facultyRows', 'facultyErrors', 'facultyShowPreview']);
    }

    public function updatedProgrammeFile()
    {
        $this->validate(['programmeFile' => 'required|file|mimes:csv,txt|max:2048']);
        $this->parseProgramme();
    }

    private function normalizeKey(?string $v): string
    {
        $v = strtoupper(trim((string) $v));
        $v = preg_replace('/\s+/', ' ', $v);   // collapse double spaces
        $v = str_replace(['–', '—'], '-', $v); // en/em dash → hyphen
        return $v;
    }

    private function parseProgramme()
    {
        $this->programmeRows = [];
        $this->programmeErrors = [];

        $facultyMap = Faculty::pluck('faculty_id', 'faculty_code')->mapWithKeys(fn ($id, $code) => [$this->normalizeKey($code) => $id]);
        $existingProgrammes = Programme::pluck('programme_code')->map(fn ($c) => strtoupper(trim($c)))->flip();
        $typeMap = ProgrammeType::get()->mapWithKeys(fn ($t) => [$this->normalizeKey($t->name) => $t->id]);
        $seen = [];
        $repeats = 0;

        $csv = array_map('str_getcsv', file($this->programmeFile->getRealPath()));
        array_shift($csv);

        foreach ($csv as $index => $row) {
            $rowNumber = $index + 2;
            if (empty(array_filter($row))) continue;

            $data = [
                'programme_code'      => trim($row[0] ?? ''),
                'programme_name'      => trim($row[1] ?? ''),
                'level'               => trim($row[2] ?? ''),
                'faculty_code'        => trim($row[3] ?? ''),
                'programme_type_name' => trim($row[4] ?? ''),
                'row_number'          => $rowNumber,
            ];

            $errors = [];
            if ($data['programme_code'] === '') $errors[] = 'Programme code is required';
            if ($data['programme_name'] === '') $errors[] = 'Programme name is required';

            $facultyId = $facultyMap[$this->normalizeKey($data['faculty_code'])] ?? null;
            if ($data['faculty_code'] === '') {
                $errors[] = 'Faculty code is required';
            } elseif (! $facultyId) {
                $errors[] = "Faculty '{$data['faculty_code']}' not found — import faculty first";
            }

            $typeId = $typeMap[$this->normalizeKey($data['programme_type_name'])] ?? null;
            if ($data['programme_type_name'] === '') {
                $errors[] = 'Programme type is required';
            } elseif (! $typeId) {
                $errors[] = "Programme type '{$data['programme_type_name']}' not recognised";
            }

            if (empty($errors)) {
                $repeat = $this->checkRepeat($seen, $this->normalizeKey($data['programme_code']), $data,
                    ['programme_name', 'level', 'faculty_code', 'programme_type_name'], 'programme code');
                if ($repeat === 'same') { $repeats++; continue; }
                if ($repeat !== null) $errors[] = $repeat;
            }

            if (empty($errors)) {
                $data['faculty_id'] = $facultyId;
                $data['programme_type_id'] = $typeId;
                $data['is_new'] = ! $existingProgrammes->has(strtoupper(trim($data['programme_code'])));
                $this->programmeRows[] = $data;
            } else {
                $this->programmeErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
            }
        }

        if (count($this->programmeRows) > 0) {
            $this->programmeShowPreview = true;
            Flux::toast(variant: 'success', text: count($this->programmeRows) . ' valid programme rows found.' . $this->repeatNote($repeats));
        }
        if (count($this->programmeErrors) > 0) {
            Flux::toast(variant: 'warning', text: count($this->programmeErrors) . ' rows have errors.');
        }
    }

    public function importProgramme()
    {
        if (empty($this->programmeRows)) {
            Flux::toast(variant: 'danger', text: 'No valid rows to import.');
            return;
        }

        $created = 0; $updated = 0;

        DB::transaction(function () use (&$created, &$updated) {
            foreach ($this->programmeRows as $row) {
                $programme = Programme::updateOrCreate(
                    ['programme_code' => $row['programme_code']],
                    [
                        'programme_name'    => $row['programme_name'],
                        'level'             => $row['level'],
                        'faculty_id'        => $row['faculty_id'],
                        'programme_type_id' => $row['programme_type_id'],
                    ]
                );
                $programme->wasRecentlyCreated ? $created++ : $updated++;
            }
        });

        Flux::toast(variant: 'success', text: "Programme import done: {$created} created, {$updated} updated.");
        $this->reset(['programmeFile', 'programmeRows', 'programmeErrors', 'programmeShowPreview']);
    }

    public function downloadTemplate($type)
    {
        $templates = [
            'faculty'   => "faculty_code,faculty_name\nS7,FACULTY OF EDUCATION\n",
            'programme' => "programme_code,programme_name,level,faculty_code,programme_type_name\nBE02,IJAZAH SARJANA MUDA PENDIDIKAN ISLAM DENGAN MULTIMEDIA (KEPUJIAN),Ijazah Sarjana Muda,S7,\"DIPLOMA DAN DEGREE (SEPENUH MASA)\"\n",
            'course' => "course_code,course_name,credit_hours\nPBIM3073,PEDAGOGI PENDIDIKAN ISLAM I,3\n",
            'course_programme' => "course_code,programme_code\nPBIM3073,BE02\nPBIM3073,MS39\n",
            'academic_session' => "session_code,academic_year,term,programme_type_name,start_date,end_date,pdp_start_date,pdp_end_date\n1271,2026/2027,1,\"DIPLOMA DAN DEGREE (SEPENUH MASA)\",2026-09-01,2027-01-31,2026-09-10,2027-01-20\n",
            'enrollment' => "semester_id,course_code,staff_no,lecturer_name,lecturer_faculty,matric_no,student_name,program_code,jbtn\n1271,PBIM3073,1454,KAMARULNIZAM BIN SANI,S7,23BE02223,NURUL SYAFIQAH BINTI OTHMAN,BE02,JABATAN PERAKAUNAN\n",
            'department' => "department_code,department_name,faculty_code\nJPA,JABATAN PERAKAUNAN,S7\n",
            'email' => "type,identifier,email\nlecturer,1454,someone@uis.edu.my\nstudent,2552001,2552001@undergrad.uis.edu.my\n",
        ];

        $content = $templates[$type] ?? '';

        return response()->streamDownload(
            fn () => print($content),
            "{$type}_template.csv",
            ['Content-Type' => 'text/csv']
        );
    }

    public function updatedCourseFile()
    {
        $this->validate(['courseFile' => 'required|file|mimes:csv,txt|max:2048']);
        $this->parseCourse();
    }

    private function parseCourse()
    {
        $this->reset(['coursePreview', 'courseCacheKey', 'courseValidCount', 'courseNewCount']);
        $this->courseErrors = [];

        $rows = [];   // local, not a public property
        $existing = Course::pluck('course_code')->map(fn ($c) => $this->normalizeKey($c))->flip();
        $seen = [];
        $repeats = 0;

        $csv = array_map('str_getcsv', file($this->courseFile->getRealPath()));
        array_shift($csv);

        foreach ($csv as $index => $row) {
            $rowNumber = $index + 2;
            if (empty(array_filter($row))) continue;

            $data = [
                'course_code'  => trim($row[0] ?? ''),
                'course_name'  => trim($row[1] ?? ''),
                'credit_hours' => trim($row[2] ?? ''),
                'row_number'   => $rowNumber,
            ];

            $errors = [];
            if ($data['course_code'] === '') $errors[] = 'Course code is required';
            if ($data['course_name'] === '') $errors[] = 'Course name is required';
            if ($data['credit_hours'] !== '' && ! ctype_digit($data['credit_hours'])) {
                $errors[] = "Credit hours must be a number, got '{$data['credit_hours']}'";
            }

            if (empty($errors)) {
                $repeat = $this->checkRepeat($seen, $this->normalizeKey($data['course_code']), $data,
                    ['course_name', 'credit_hours'], 'course code');
                if ($repeat === 'same') { $repeats++; continue; }
                if ($repeat !== null) $errors[] = $repeat;
            }

            if (empty($errors)) {
                $data['is_new'] = ! $existing->has($this->normalizeKey($data['course_code']));
                $rows[] = $data;
            } else {
                $this->courseErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
            }
        }

        if (count($rows) > 0) {
            $this->courseCacheKey = 'import:course:' . auth()->id() . ':' . str()->uuid();
            Cache::put($this->courseCacheKey, $rows, now()->addHour());

            $this->coursePreview    = array_slice($rows, 0, 50);
            $this->courseValidCount = count($rows);
            $this->courseNewCount   = count(array_filter($rows, fn ($r) => $r['is_new']));

            $this->courseShowPreview = true;
            Flux::toast(variant: 'success', text: count($rows) . ' valid course rows found.' . $this->repeatNote($repeats));
        }

        if (count($this->courseErrors) > 0) {
            Flux::toast(variant: 'warning', text: count($this->courseErrors) . ' rows have errors.');
        }
    }

    public function importCourse()
    {
        if (! $this->courseCacheKey) {
            Flux::toast(variant: 'danger', text: 'No valid rows to import.');
            return;
        }

        $rows = Cache::get($this->courseCacheKey);

        if (! $rows) {
            Flux::toast(variant: 'danger', text: 'Preview expired. Please re-upload the file.');
            return;
        }

        $newCount = $this->courseNewCount;
        $updateCount = $this->courseValidCount - $newCount;

        $payload = collect($rows)->map(fn ($r) => [
            'course_code'  => $r['course_code'],
            'course_name'  => $r['course_name'],
            'credit_hours' => $r['credit_hours'] !== '' ? (int) $r['credit_hours'] : null,
        ]);

        DB::transaction(function () use ($payload) {
            $payload->chunk(500)->each(fn ($chunk) =>
                Course::upsert($chunk->all(), ['course_code'], ['course_name', 'credit_hours'])
            );
        });

        Cache::forget($this->courseCacheKey);

        Flux::toast(variant: 'success', text: "Course import done: {$newCount} created, {$updateCount} updated.");

        $this->reset([
            'courseFile', 'coursePreview', 'courseCacheKey',
            'courseValidCount', 'courseNewCount',
            'courseErrors', 'courseShowPreview',
        ]);
    }

    public function updatedLinkFile()
    {
        $t = microtime(true);
        $this->validate(['linkFile' => 'required|file|mimes:csv,txt|max:2048']);
        logger()->info('LINK 1 validate', ['s' => round(microtime(true) - $t, 3)]);

        $this->parseLink();
    }

    private function parseLink()
    {
        $tStart = microtime(true);
        logger()->info('LINK 0 memory_limit', ['limit' => ini_get('memory_limit')]);

        $this->reset(['linkPreview', 'linkCacheKey', 'linkValidCount', 'linkNewCount', 'linkErrorCount']);
        $this->linkErrors = [];

        $rows = [];
        $seen = [];

        $errorCount = 0;
        $dupeCount = 0;
        $blankCount = 0;

        $t = microtime(true);
        $courseMap = Course::get()->mapWithKeys(fn ($c) => [$this->normalizeKey($c->course_code) => $c->course_id]);
        logger()->info('LINK 2 courseMap', ['s' => round(microtime(true) - $t, 3), 'n' => $courseMap->count()]);

        $t = microtime(true);
        $progMap = Programme::get()->mapWithKeys(fn ($p) => [$this->normalizeKey($p->programme_code) => $p->programme_id]);
        logger()->info('LINK 3 progMap', ['s' => round(microtime(true) - $t, 3), 'n' => $progMap->count()]);

        $t = microtime(true);
        $existing = DB::table('course_programme')
            ->get()
            ->map(fn ($r) => $r->course_id . '-' . $r->programme_id)
            ->flip();
        logger()->info('LINK 4 existing', ['s' => round(microtime(true) - $t, 3), 'n' => $existing->count()]);

        $t = microtime(true);

        $t = microtime(true);
        logger()->info('LINK 5 stream start');
        $lineCount = 0;

       foreach ($this->readCsv($this->linkFile->getRealPath()) as $rowNumber => $entry) {
            $lineCount++;
            $row = $entry['row'];
            $idx = $entry['idx'];

            if (empty(array_filter($row))) { $blankCount++; continue; }

           $data = [
                'course_code'    => trim($row[$idx['course_code'] ?? 0] ?? ''),
                'programme_code' => trim($row[$idx['programme_code'] ?? 1] ?? ''),
                'row_number'     => $rowNumber,
            ];

            $errors = [];

            $courseId = $courseMap[$this->normalizeKey($data['course_code'])] ?? null;
            if ($data['course_code'] === '') {
                $errors[] = 'Course code is required';
            } elseif (! $courseId) {
                $errors[] = "Course '{$data['course_code']}' not found — import courses first";
            }

            $progId = $progMap[$this->normalizeKey($data['programme_code'])] ?? null;
            if ($data['programme_code'] === '') {
                $errors[] = 'Programme code is required';
            } elseif (! $progId) {
                $errors[] = "Programme '{$data['programme_code']}' not found — import programmes first";
            }

            if (! empty($errors)) {
                $errorCount++;
                if (count($this->linkErrors) < 100) {
                    $this->linkErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
                }
                continue;
            }

            $pair = $courseId . '-' . $progId;
             if (isset($seen[$pair])) { $dupeCount++; continue; }
            $seen[$pair] = true;

            $data['course_id']    = $courseId;
            $data['programme_id'] = $progId;
            $data['is_new']       = ! $existing->has($pair);
            $rows[] = $data;
        }

        logger()->info('LINK 6 loop', [
            'lines'  => $lineCount,
            'valid'  => count($rows),
            'errors' => $errorCount,
            'dupes'  => $dupeCount,
            'blanks' => $blankCount,
        ]);

        if (count($rows) > 0) {
            $t = microtime(true);
            $this->linkCacheKey = 'import:link:' . auth()->id() . ':' . str()->uuid();
            Cache::put($this->linkCacheKey, $rows, now()->addHour());
            logger()->info('LINK 7 cache write', ['s' => round(microtime(true) - $t, 3)]);

            $this->linkPreview    = array_slice($rows, 0, 50);
            $this->linkValidCount = count($rows);
            $this->linkNewCount   = count(array_filter($rows, fn ($r) => $r['is_new']));

            $this->linkShowPreview = true;
            Flux::toast(variant: 'success', text: count($rows) . ' valid links found.');
        }

        if (count($this->linkErrors) > 0) {
            Flux::toast(variant: 'warning', text: count($this->linkErrors) . ' rows have errors.');
        }

        logger()->info('LINK 8 TOTAL', [
            's' => round(microtime(true) - $tStart, 3),
            'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);
    }

    public function importLink()
    {
        if (! $this->linkCacheKey) {
            Flux::toast(variant: 'danger', text: 'No valid rows to import.');
            return;
        }

        $rows = Cache::get($this->linkCacheKey);

        if (! $rows) {
            Flux::toast(variant: 'danger', text: 'Preview expired. Please re-upload the file.');
            return;
        }

        $newCount = $this->linkNewCount;
        $existingCount = $this->linkValidCount - $newCount;

        $payload = collect($rows)->map(fn ($r) => [
            'course_id'    => $r['course_id'],
            'programme_id' => $r['programme_id'],
        ]);

        DB::transaction(function () use ($payload) {
            $payload->chunk(1000)->each(fn ($chunk) =>
                DB::table('course_programme')->upsert(
                    $chunk->all(),
                    ['course_id', 'programme_id'],
                    ['course_id']
                )
            );
        });

        Cache::forget($this->linkCacheKey);

        Flux::toast(variant: 'success', text: "Links: {$newCount} created, {$existingCount} already existed.");

        $this->reset([
            'linkFile', 'linkPreview', 'linkCacheKey',
            'linkValidCount', 'linkNewCount', 'linkErrorCount',
            'linkErrors', 'linkShowPreview',
        ]);
    }


public function updatedSessionFile()
{
    $this->validate(['sessionFile' => 'required|file|mimes:csv,txt|max:2048']);
    $this->parseSession();
}

private function parseSession()
{
    $this->sessionRows = [];
    $this->sessionErrors = [];

    $typeMap = ProgrammeType::get()->mapWithKeys(fn ($t) => [$this->normalizeKey($t->name) => $t->id]);

    $existing = AcademicSession::get()
        ->map(fn ($s) => $this->normalizeKey($s->session_code) . '-' . $s->programme_type_id)
        ->flip();
    $seen = [];
    $repeats = 0;

    $csv = array_map('str_getcsv', file($this->sessionFile->getRealPath()));
    array_shift($csv);

    foreach ($csv as $index => $row) {
        $rowNumber = $index + 2;
        if (empty(array_filter($row))) continue;

        $data = [
            'session_code'        => trim($row[0] ?? ''),
            'academic_year'       => trim($row[1] ?? ''),
            'term'                => trim($row[2] ?? ''),
            'programme_type_name' => trim($row[3] ?? ''),
            'start_date'          => trim($row[4] ?? ''),
            'end_date'            => trim($row[5] ?? ''),
            'pdp_start_date'      => trim($row[6] ?? ''),
            'pdp_end_date'        => trim($row[7] ?? ''),
            'row_number'          => $rowNumber,
        ];

        $errors = [];

        if ($data['session_code'] === '')  $errors[] = 'Session code is required';
        if ($data['academic_year'] === '') $errors[] = 'Academic year is required';

        if ($data['term'] === '') {
            $errors[] = 'Term is required';
        } elseif (! ctype_digit($data['term'])) {
            $errors[] = "Term must be a number, got '{$data['term']}'";
        }

        $typeId = $typeMap[$this->normalizeKey($data['programme_type_name'])] ?? null;
        if ($data['programme_type_name'] === '') {
            $errors[] = 'Programme type is required';
        } elseif (! $typeId) {
            $errors[] = "Programme type '{$data['programme_type_name']}' not recognised";
        }

        // Dates are optional, but must be valid if present
        foreach (['start_date', 'end_date', 'pdp_start_date', 'pdp_end_date'] as $field) {
            if ($data[$field] === '') continue;

            try {
                $data[$field] = \Carbon\Carbon::parse($data[$field])->format('Y-m-d');
            } catch (\Exception $e) {
                $errors[] = "Invalid {$field}: '{$data[$field]}'";
            }
        }

        if ($data['start_date'] && $data['end_date'] && $data['start_date'] > $data['end_date']) {
            $errors[] = 'Start date is after end date';
        }

        if (empty($errors)) {
            $repeat = $this->checkRepeat($seen, $this->normalizeKey($data['session_code']) . '-' . $typeId, $data,
                ['academic_year', 'term', 'start_date', 'end_date', 'pdp_start_date', 'pdp_end_date'],
                'session code and programme type');
            if ($repeat === 'same') { $repeats++; continue; }
            if ($repeat !== null) $errors[] = $repeat;
        }

        if (empty($errors)) {
            $data['programme_type_id'] = $typeId;
            $data['is_new'] = ! $existing->has($this->normalizeKey($data['session_code']) . '-' . $typeId);
            $this->sessionRows[] = $data;
        } else {
            $this->sessionErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
        }
    }

    if (count($this->sessionRows) > 0) {
        $this->sessionShowPreview = true;
        Flux::toast(variant: 'success', text: count($this->sessionRows) . ' valid session rows found.' . $this->repeatNote($repeats));
    }
    if (count($this->sessionErrors) > 0) {
        Flux::toast(variant: 'warning', text: count($this->sessionErrors) . ' rows have errors.');
    }
}

public function importSession()
{
    if (empty($this->sessionRows)) {
        Flux::toast(variant: 'danger', text: 'No valid rows to import.');
        return;
    }

    $created = 0; $updated = 0;

    DB::transaction(function () use (&$created, &$updated) {
        foreach ($this->sessionRows as $row) {
           $session = AcademicSession::updateOrCreate(
                [
                    'session_code'      => $row['session_code'],
                    'programme_type_id' => $row['programme_type_id'],
                ],
                [
                    'academic_year'  => $row['academic_year'],
                    'term'           => (int) $row['term'],
                    'start_date'     => $row['start_date'] ?: null,
                    'end_date'       => $row['end_date'] ?: null,
                    'pdp_start_date' => $row['pdp_start_date'] ?: null,
                    'pdp_end_date'   => $row['pdp_end_date'] ?: null,
                ]
            );
            $session->wasRecentlyCreated ? $created++ : $updated++;
        }
    });

    Flux::toast(variant: 'success', text: "Session import done: {$created} created, {$updated} updated.");
    $this->reset(['sessionFile', 'sessionRows', 'sessionErrors', 'sessionShowPreview']);
}

public function updatedDepartmentFile()
{
    $this->validate(['departmentFile' => 'required|file|mimes:csv,txt|max:2048']);
    $this->parseDepartment();
}

private function parseDepartment()
{
    $this->departmentRows = [];
    $this->departmentErrors = [];

    $facultyMap = Faculty::get()->mapWithKeys(
        fn ($f) => [$this->normalizeKey($f->faculty_code) => $f->faculty_id]
    );
    $existing = Department::pluck('code')->map(fn ($c) => $this->normalizeKey($c))->flip();

    // departments has a unique (faculty_id, name) index: remember which code owns
    // each name so a row that would break it is rejected here, not by the database.
    $nameOwner = Department::get(['code', 'name', 'faculty_id'])->mapWithKeys(fn ($d) => [
        $d->faculty_id . '|' . $this->normalizeKey($d->name) => $d->code,
    ]);

    $seen = [];       // department code        => first row
    $seenName = [];   // faculty_id|NAME        => ['row', 'code']
    $repeats = 0;

    $csv = array_map('str_getcsv', file($this->departmentFile->getRealPath()));
    array_shift($csv);

    foreach ($csv as $index => $row) {
        $rowNumber = $index + 2;
        if (empty(array_filter($row))) continue;

        $data = [
            'department_code' => trim($row[0] ?? ''),
            'department_name' => trim($row[1] ?? ''),
            'faculty_code'    => trim($row[2] ?? ''),
            'row_number'      => $rowNumber,
        ];

        $errors = [];
        if ($data['department_code'] === '') $errors[] = 'Department code is required';
        if ($data['department_name'] === '') $errors[] = 'Department name is required';

        $facultyId = $facultyMap[$this->normalizeKey($data['faculty_code'])] ?? null;
        if ($data['faculty_code'] === '') {
            $errors[] = 'Faculty code is required';
        } elseif (! $facultyId) {
            $errors[] = "Faculty '{$data['faculty_code']}' not found — import faculties first";
        }

        if (empty($errors)) {
            $codeKey = $this->normalizeKey($data['department_code']);
            $nameKey = $facultyId . '|' . $this->normalizeKey($data['department_name']);

            $repeat = $this->checkRepeat($seen, $codeKey, $data, ['department_name', 'faculty_code'], 'department code');
            if ($repeat === 'same') { $repeats++; continue; }

            if ($repeat !== null) {
                $errors[] = $repeat;
            } elseif (isset($seenName[$nameKey]) && $seenName[$nameKey]['code'] !== $codeKey) {
                $errors[] = "Same department name under this faculty as row {$seenName[$nameKey]['row']} (code {$seenName[$nameKey]['code']}) — one name can only have one code";
            } elseif (isset($nameOwner[$nameKey]) && $this->normalizeKey($nameOwner[$nameKey]) !== $codeKey) {
                $errors[] = "Department '{$data['department_name']}' already exists under this faculty with code '{$nameOwner[$nameKey]}'";
            } else {
                $seenName[$nameKey] = ['row' => $rowNumber, 'code' => $codeKey];
            }
        }

        if (empty($errors)) {
            $data['faculty_id'] = $facultyId;
            $data['is_new'] = ! $existing->has($this->normalizeKey($data['department_code']));
            $this->departmentRows[] = $data;
        } else {
            $this->departmentErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
        }
    }

    if (count($this->departmentRows) > 0) {
        $this->departmentShowPreview = true;
        Flux::toast(variant: 'success', text: count($this->departmentRows) . ' valid department rows found.' . $this->repeatNote($repeats));
    }
    if (count($this->departmentErrors) > 0) {
        Flux::toast(variant: 'warning', text: count($this->departmentErrors) . ' rows have errors.');
    }
}

public function importDepartment()
{
    if (empty($this->departmentRows)) {
        Flux::toast(variant: 'danger', text: 'No valid rows to import.');
        return;
    }

    $created = 0; $updated = 0;

    try {
        DB::transaction(function () use (&$created, &$updated) {
            foreach ($this->departmentRows as $row) {
                $dept = Department::updateOrCreate(
                    ['code' => $row['department_code']],
                    [
                        'name'       => $row['department_name'],
                        'faculty_id' => $row['faculty_id'],
                    ]
                );
                $dept->wasRecentlyCreated ? $created++ : $updated++;
            }
        });
    } catch (\Illuminate\Database\QueryException $e) {
        // Unique (faculty_id, name) or code — data changed between preview and import.
        logger()->warning('Department import rolled back', ['error' => $e->getMessage()]);
        Flux::toast(variant: 'danger', text: 'Import cancelled and nothing was saved: a department code or name clashes with an existing department. Re-upload the file to see which rows.');
        return;
    }

    Flux::toast(variant: 'success', text: "Department import done: {$created} created, {$updated} updated.");
    $this->reset(['departmentFile', 'departmentRows', 'departmentErrors', 'departmentShowPreview']);
}

public function updatedEmailFile()
{
    abort_unless(auth()->user()?->isAdmin(), 403);

    $this->validate(['emailFile' => 'required|file|extensions:csv,txt|max:2048']);
    $this->parseEmail();
}

/**
 * Email import: type,identifier,email.
 *
 * Only UPDATES existing users — matched on matric/staff number, the same keys
 * Login::identify uses. Never creates users. Each row lands in exactly one bucket:
 * update · unchanged · error (invalid, not found, duplicate in file, taken by another user).
 */
private function parseEmail(): void
{
    $this->cancelEmail(keepFile: true);

    $studentMap = Student::pluck('users_id', 'matric_number')
        ->mapWithKeys(fn ($usersId, $matric) => [$this->normalizeKey($matric) => (int) $usersId]);
    $lecturerMap = Lecturer::pluck('users_id', 'staff_number')
        ->mapWithKeys(fn ($usersId, $staff) => [StaffNumber::normalize($staff) => (int) $usersId]);

    // Current emails, both directions, lowercased.
    $currentEmail = [];   // users_id => email
    $emailOwner   = [];   // email    => users_id
    User::whereNotNull('email')->where('email', '<>', '')->select('id', 'email')
        ->each(function ($u) use (&$currentEmail, &$emailOwner) {
            $e = strtolower(trim($u->email));
            $currentEmail[(int) $u->id] = $e;
            $emailOwner[$e] = (int) $u->id;
        });

    $updates     = [];   // users_id => ['users_id', 'email']
    $seenEmail   = [];   // email    => row number
    $seenUser    = [];   // users_id => row number
    $headerOk    = null;

    foreach ($this->readCsv($this->emailFile->getRealPath()) as $rowNumber => $entry) {
        $row = $entry['row'];
        $idx = $entry['idx'];

        if ($headerOk === null) {
            $headerOk = isset($idx['type'], $idx['identifier'], $idx['email']);
            if (! $headerOk) {
                Flux::toast(variant: 'danger', text: 'Header must contain: type, identifier, email. Found: ' . implode(', ', array_keys($idx)));
                return;
            }
        }

        if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
            continue;
        }

        $data = [
            'row'        => $rowNumber,
            'type'       => strtolower(trim($row[$idx['type']] ?? '')),
            'identifier' => trim($row[$idx['identifier']] ?? ''),
            'email'      => strtolower(trim($row[$idx['email']] ?? '')),
        ];

        $errors  = [];
        $usersId = null;

        if (! in_array($data['type'], ['student', 'lecturer'], true)) {
            $errors[] = "Type must be 'student' or 'lecturer'";
        }

        if ($data['identifier'] === '') {
            $errors[] = 'Identifier (matric/staff number) is required';
        }

        if ($data['email'] === '') {
            $errors[] = 'Email is required';
        } elseif (strlen($data['email']) > 191 || ! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }

        if (empty($errors)) {
            $usersId = $data['type'] === 'student'
                ? ($studentMap[$this->normalizeKey($data['identifier'])] ?? null)
                : ($lecturerMap[StaffNumber::normalize($data['identifier'])] ?? null);

            if (! $usersId) {
                $errors[] = $data['type'] === 'student'
                    ? "Matric number '{$data['identifier']}' not found in the system"
                    : "Staff number '{$data['identifier']}' not found in the system";
            }
        }

        if (empty($errors)) {
            if (isset($seenEmail[$data['email']])) {
                $errors[] = "Same email as row {$seenEmail[$data['email']]}";
            } elseif (isset($seenUser[$usersId])) {
                $errors[] = "Same person as row {$seenUser[$usersId]}";
            } elseif (isset($emailOwner[$data['email']]) && $emailOwner[$data['email']] !== $usersId) {
                $errors[] = 'Email already belongs to another account';
            }
        }

        if (! empty($errors)) {
            $this->emailErrorCount++;
            if (count($this->emailErrors) < 100) {
                $this->emailErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
            }
            continue;
        }

        $seenEmail[$data['email']] = $rowNumber;
        $seenUser[$usersId]        = $rowNumber;

        if (($currentEmail[$usersId] ?? null) === $data['email']) {
            $this->emailUnchangedCount++;
            continue;
        }

        $updates[$usersId] = ['users_id' => $usersId, 'email' => $data['email']];

        if (count($this->emailPreview) < 10) {
            $this->emailPreview[] = $data + ['current' => $currentEmail[$usersId] ?? null];
        }
    }

    $this->emailUpdateCount = count($updates);

    if ($this->emailUpdateCount > 0) {
        $this->emailCacheKey = 'imports/email-' . auth()->id() . '-' . str()->uuid() . '.json';
        Storage::disk('local')->put($this->emailCacheKey, json_encode(array_values($updates)));
    }

    $this->emailShowPreview = true;

    Flux::toast(text: "{$this->emailUpdateCount} to update · {$this->emailUnchangedCount} unchanged · {$this->emailErrorCount} rejected.");
}

public function importEmail()
{
    abort_unless(auth()->user()?->isAdmin(), 403);
    $this->assertSafeEmailKey($this->emailCacheKey);

    if (! Storage::disk('local')->exists($this->emailCacheKey)) {
        Flux::toast(variant: 'danger', text: 'Preview expired. Please re-upload the file.');
        return;
    }

    $rows    = json_decode(Storage::disk('local')->get($this->emailCacheKey), true) ?: [];
    $updated = 0;

    try {
        DB::transaction(function () use ($rows, &$updated) {
            foreach (array_chunk($rows, 500) as $chunk) {
                foreach ($chunk as $r) {
                    $updated += User::whereKey((int) $r['users_id'])->update(['email' => $r['email']]);
                }
            }
        });
    } catch (\Illuminate\Database\QueryException $e) {
        // Unique index on users.email — data changed between preview and import.
        logger()->warning('Email import rolled back', ['error' => $e->getMessage()]);
        Flux::toast(variant: 'danger', text: 'Import cancelled: an email is already used by another account. Re-upload the file to see which rows.');
        return;
    }

    logger()->info('Email import done', ['updated' => $updated, 'by_user_id' => auth()->id()]);

    Flux::toast(variant: 'success', text: "Email import done: {$updated} account(s) updated.");
    $this->cancelEmail();
}

public function cancelEmail(bool $keepFile = false): void
{
    if ($this->emailCacheKey && preg_match('#^imports/email-\d+-[0-9a-f-]{36}\.json$#', $this->emailCacheKey) === 1) {
        Storage::disk('local')->delete($this->emailCacheKey);
    }

    $this->reset([
        'emailCacheKey', 'emailShowPreview', 'emailPreview', 'emailErrors',
        'emailUpdateCount', 'emailUnchangedCount', 'emailErrorCount',
    ]);

    if (! $keepFile) {
        $this->reset('emailFile');
    }
}

private function assertSafeEmailKey(?string $key): void
{
    abort_unless(
        is_string($key) && preg_match('#^imports/email-\d+-[0-9a-f-]{36}\.json$#', $key) === 1,
        403,
        'Invalid import reference.'
    );
}

    /* =====================================================================
     * ENROLLMENT
     *
     * Same shape as the email import: parse → put every row in exactly one
     * bucket (adds something · already up to date · duplicate inside the file ·
     * rejected) → show the counts → write only on the second click.
     *
     * Rows that would change nothing are NOT stored in the preview file, so the
     * import step only ever writes what is missing, and re-uploading the same
     * file is harmless.
     * ===================================================================== */

    public function updatedEnrollFile()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        try {
            $this->validate(['enrollFile' => 'required|file|extensions:csv,txt|max:20480']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Flux::toast(variant: 'danger', text: collect($e->errors())->flatten()->implode(' | '));
            throw $e;
        }

        $this->parseEnroll();
    }

    private function parseEnroll(): void
    {
        $tStart = microtime(true);

        $this->cancelEnroll(keepFile: true);

        $facultyMap = Faculty::get()->mapWithKeys(fn ($f) => [$this->normalizeKey($f->faculty_code) => $f->faculty_id]);
        $courseMap  = Course::get()->mapWithKeys(fn ($c) => [$this->normalizeKey($c->course_code) => $c->course_id]);
        $progMap    = Programme::get()->mapWithKeys(fn ($p) => [$this->normalizeKey($p->programme_code) => [
            'id' => $p->programme_id, 'type_id' => $p->programme_type_id,
        ]]);
        $sessionMap = AcademicSession::get()->mapWithKeys(fn ($s) => [
            $this->normalizeKey($s->session_code) . '-' . $s->programme_type_id => $s->academic_sessions_id,
        ]);
        $deptByName = Department::get()->mapWithKeys(fn ($d) => [
            $d->faculty_id . '|' . $this->normalizeKey($d->name) => [
                'id' => $d->department_id, 'faculty_id' => $d->faculty_id,
            ],
        ]);

        $rows       = [];
        $errorCount = 0;
        $missing    = [];   // kind => [label => number of rows]

        $noteMissing = function (string $kind, string $label) use (&$missing) {
            $label = $this->normalizeKey($label);
            $missing[$kind][$label] = ($missing[$kind][$label] ?? 0) + 1;
        };

        foreach ($this->readCsv($this->enrollFile->getRealPath()) as $rowNumber => $entry) {
            $row = $entry['row'];
            $idx = $entry['idx'];

            if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            $data = [
                'session_code'             => trim($row[$idx['semester_id'] ?? 0] ?? ''),
                'course_code'              => trim($row[$idx['course_code'] ?? 1] ?? ''),
                'staff_number'             => StaffNumber::normalize($row[$idx['staff_no'] ?? 2] ?? ''),
                'lecturer_name'            => trim($row[$idx['lecturer_name'] ?? 3] ?? ''),
                'lecturer_faculty_code'    => trim($row[$idx['lecturer_faculty'] ?? 4] ?? ''),
                'matric_number'            => trim($row[$idx['matric_no'] ?? 5] ?? ''),
                'student_name'             => trim($row[$idx['student_name'] ?? 6] ?? ''),
                'programme_code'           => trim($row[$idx['program_code'] ?? 7] ?? ''),
                'lecturer_department_name' => trim($row[$idx['jbtn'] ?? 8] ?? ''),
                'row_number'               => $rowNumber,
            ];

            $errors = [];

            // lecturer_department_name is optional: CLIC does not record departments.
            foreach (['session_code', 'course_code', 'staff_number', 'lecturer_name',
                    'lecturer_faculty_code', 'matric_number', 'student_name',
                    'programme_code'] as $field) {
                if ($data[$field] === '') {
                    $errors[] = str_replace('_', ' ', ucfirst($field)) . ' is required';
                }
            }

            $courseId = $courseMap[$this->normalizeKey($data['course_code'])] ?? null;
            if ($data['course_code'] !== '' && ! $courseId) {
                $errors[] = "Course '{$data['course_code']}' not found";
                $noteMissing('course', $data['course_code']);
            }

            $prog = $progMap[$this->normalizeKey($data['programme_code'])] ?? null;
            if ($data['programme_code'] !== '' && ! $prog) {
                $errors[] = "Programme '{$data['programme_code']}' not found";
                $noteMissing('programme', $data['programme_code']);
            }

            $sessionId = null;
            if ($prog && $data['session_code'] !== '') {
                $key = $this->normalizeKey($data['session_code']) . '-' . $prog['type_id'];
                $sessionId = $sessionMap[$key] ?? null;
                if (! $sessionId) {
                    $errors[] = "Session '{$data['session_code']}' not found for this programme type";
                    $noteMissing('session', "{$data['session_code']} (programme {$data['programme_code']})");
                }
            }

            $csvFacultyId = $facultyMap[$this->normalizeKey($data['lecturer_faculty_code'])] ?? null;
            if ($data['lecturer_faculty_code'] !== '' && ! $csvFacultyId) {
                $errors[] = "Faculty '{$data['lecturer_faculty_code']}' not found";
                $noteMissing('faculty', $data['lecturer_faculty_code']);
            }

            $dept = null;
            if ($csvFacultyId && $data['lecturer_department_name'] !== '') {
                $key = $csvFacultyId . '|' . $this->normalizeKey($data['lecturer_department_name']);
                $dept = $deptByName[$key] ?? null;
                if (! $dept) {
                    $errors[] = "Department '{$data['lecturer_department_name']}' not found under faculty '{$data['lecturer_faculty_code']}'";
                    $noteMissing('department', "{$data['lecturer_department_name']} ({$data['lecturer_faculty_code']})");
                }
            }

            if (! empty($errors)) {
                $errorCount++;
                if (count($this->enrollErrors) < 100) {
                    $this->enrollErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
                }
                continue;
            }

            $data['course_id']     = $courseId;
            $data['programme_id']  = $prog['id'];
            $data['session_id']    = $sessionId;
            // Faculty comes straight from the CSV, not via department.
            $data['faculty_id']    = $csvFacultyId;
            $data['department_id'] = $dept['id'] ?? null;

            $rows[] = $data;
        }

        $plan = $this->planEnroll($rows);

        if ($plan['write'] !== []) {
            $this->enrollCacheKey = 'imports/enroll-' . auth()->id() . '-' . str()->uuid() . '.json';
            Storage::disk('local')->put($this->enrollCacheKey, json_encode($plan['write']));
        }

        $this->enrollValidCount        = count($rows);
        $this->enrollNewRowCount       = $plan['new_rows'];
        $this->enrollUnchangedRowCount = $plan['unchanged_rows'];
        $this->enrollDuplicateRowCount = $plan['duplicate_rows'];
        $this->enrollStats             = $plan['stats'];
        $this->enrollPreview           = $plan['preview'];
        $this->enrollMissing           = $this->summariseMissing($missing);
        $this->enrollErrorCount        = $errorCount;
        $this->enrollShowPreview       = true;

        logger()->info('Enrollment preview built', [
            'valid'   => count($rows),
            'new'     => $plan['new_rows'],
            'errors'  => $errorCount,
            'seconds' => round(microtime(true) - $tStart, 2),
            'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        Flux::toast(text: "{$this->enrollNewRowCount} to add · {$this->enrollUnchangedRowCount} already up to date · {$this->enrollErrorCount} rejected.");
    }

    /**
     * Decide, without writing anything, what each valid row would do.
     *
     * A row "adds" something when it introduces a student, lecturer, teaching
     * assignment, enrollment or pairing that neither the database nor an earlier
     * row of the file already has (or fills in a lecturer's missing faculty).
     * Only those rows are returned in 'write'.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function planEnroll(array $rows): array
    {
        $blank = ['new' => 0, 'updated' => 0, 'unchanged' => 0];
        $stats = [
            'students'    => $blank,
            'lecturers'   => $blank,
            'assignments' => $blank,
            'enrollments' => $blank,
            'pairings'    => $blank,
        ];

        $plan = [
            'stats' => $stats, 'write' => [], 'preview' => [],
            'new_rows' => 0, 'unchanged_rows' => 0, 'duplicate_rows' => 0,
        ];

        if ($rows === []) {
            return $plan;
        }

        $ex   = $this->loadEnrollExisting($rows);
        $seen = ['student' => [], 'lecturer' => [], 'ta' => [], 'se' => [], 'sla' => []];

        foreach ($rows as $r) {
            $mKey = $this->normalizeKey($r['matric_number']);
            $sKey = $r['staff_number'];
            $c    = $r['course_id'];
            $ses  = $r['session_id'];
            $adds = [];

            $studentId = $ex['students'][$mKey] ?? null;
            $lecturer  = $ex['lecturers'][$sKey] ?? null;

            if (! isset($seen['student'][$mKey])) {
                $seen['student'][$mKey] = true;
                if ($studentId === null) {
                    $stats['students']['new']++;
                    $adds[] = 'new student';
                } else {
                    $stats['students']['unchanged']++;
                }
            }

            if (! isset($seen['lecturer'][$sKey])) {
                $seen['lecturer'][$sKey] = true;
                if ($lecturer === null) {
                    $stats['lecturers']['new']++;
                    $adds[] = 'new lecturer';
                } elseif ($lecturer['faculty_id'] === null) {
                    $stats['lecturers']['updated']++;
                    $adds[] = 'lecturer faculty filled in';
                } else {
                    $stats['lecturers']['unchanged']++;
                }
            }

            $taKey  = "{$sKey}|{$c}|{$ses}";
            $seKey  = "{$mKey}|{$c}|{$ses}";
            $slaKey = "{$mKey}|{$sKey}|{$c}|{$ses}";

            $slaSeenBefore = isset($seen['sla'][$slaKey]);

            if (! isset($seen['ta'][$taKey])) {
                $seen['ta'][$taKey] = true;
                if ($lecturer !== null && isset($ex['ta']["{$lecturer['id']}-{$c}-{$ses}"])) {
                    $stats['assignments']['unchanged']++;
                } else {
                    $stats['assignments']['new']++;
                    $adds[] = 'teaching assignment';
                }
            }

            if (! isset($seen['se'][$seKey])) {
                $seen['se'][$seKey] = true;
                if ($studentId !== null && isset($ex['se']["{$studentId}-{$c}-{$ses}"])) {
                    $stats['enrollments']['unchanged']++;
                } else {
                    $stats['enrollments']['new']++;
                    $adds[] = 'enrollment';
                }
            }

            if (! isset($seen['sla'][$slaKey])) {
                $seen['sla'][$slaKey] = true;
                if ($studentId !== null && $lecturer !== null
                    && isset($ex['sla']["{$studentId}-{$lecturer['id']}-{$c}-{$ses}"])) {
                    $stats['pairings']['unchanged']++;
                } else {
                    $stats['pairings']['new']++;
                    $adds[] = 'pairing';
                }
            }

            if ($adds !== []) {
                $plan['new_rows']++;
                $plan['write'][] = $r;

                if (count($plan['preview']) < 10) {
                    $plan['preview'][] = [
                        'row'            => $r['row_number'],
                        'session_code'   => $r['session_code'],
                        'course_code'    => $r['course_code'],
                        'staff_number'   => $r['staff_number'],
                        'lecturer_name'  => $r['lecturer_name'],
                        'matric_number'  => $r['matric_number'],
                        'student_name'   => $r['student_name'],
                        'programme_code' => $r['programme_code'],
                        'adds'           => implode(', ', $adds),
                    ];
                }
            } elseif ($slaSeenBefore) {
                $plan['duplicate_rows']++;
            } else {
                $plan['unchanged_rows']++;
            }
        }

        $plan['stats'] = $stats;

        return $plan;
    }

    /**
     * What the database already holds for the people, sessions and pairings in $rows.
     * Keys are normalised the same way on both sides so 'abc123' and 'ABC123' match.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{students: array<string,int>, lecturers: array<string,array{id:int,faculty_id:?int}>, ta: array<string,true>, se: array<string,true>, sla: array<string,true>}
     */
    private function loadEnrollExisting(array $rows): array
    {
        $matrics  = array_values(array_unique(array_column($rows, 'matric_number')));
        $staffs   = array_values(array_unique(array_column($rows, 'staff_number')));
        $sessions = array_values(array_unique(array_column($rows, 'session_id')));

        $students = [];
        foreach (array_chunk($matrics, 1000) as $chunk) {
            foreach (Student::whereIn('matric_number', $chunk)->get(['student_id', 'matric_number']) as $s) {
                $students[$this->normalizeKey($s->matric_number)] = (int) $s->student_id;
            }
        }

        $lecturers = [];
        foreach (array_chunk($staffs, 1000) as $chunk) {
            foreach (Lecturer::whereIn('staff_number', $chunk)->get(['lecturer_id', 'staff_number', 'faculty_id']) as $l) {
                $lecturers[StaffNumber::normalize($l->staff_number)] = [
                    'id'         => (int) $l->lecturer_id,
                    'faculty_id' => $l->faculty_id,
                ];
            }
        }

        $ta = $se = $sla = [];

        foreach (DB::table('teaching_assignments')->whereIn('academic_sessions_id', $sessions)
            ->select('lecturer_id', 'course_id', 'academic_sessions_id')->cursor() as $t) {
            $ta["{$t->lecturer_id}-{$t->course_id}-{$t->academic_sessions_id}"] = true;
        }

        foreach (DB::table('subject_enrollment')->whereIn('academic_sessions_id', $sessions)
            ->select('student_id', 'course_id', 'academic_sessions_id')->cursor() as $t) {
            $se["{$t->student_id}-{$t->course_id}-{$t->academic_sessions_id}"] = true;
        }

        foreach (DB::table('student_lecturer_assignments')->whereIn('academic_sessions_id', $sessions)
            ->select('student_id', 'lecturer_id', 'course_id', 'academic_sessions_id')->cursor() as $t) {
            $sla["{$t->student_id}-{$t->lecturer_id}-{$t->course_id}-{$t->academic_sessions_id}"] = true;
        }

        return ['students' => $students, 'lecturers' => $lecturers, 'ta' => $ta, 'se' => $se, 'sla' => $sla];
    }

    /**
     * Turn "which codes were missing, and on how many rows" into a short list for the
     * preview: most frequent first, capped so a bad file cannot bloat the page.
     */
    private function summariseMissing(array $missing): array
    {
        $titles = [
            'course'     => 'Courses not found — add them in step 4',
            'programme'  => 'Programmes not found — add them in step 3',
            'session'    => 'Academic sessions not found — add them in step 6',
            'faculty'    => 'Faculties not found — add them in step 1',
            'department' => 'Departments not found — add them in step 2',
        ];

        $out = [];

        foreach ($titles as $kind => $title) {
            if (empty($missing[$kind])) {
                continue;
            }

            arsort($missing[$kind]);

            $items = [];
            foreach (array_slice($missing[$kind], 0, 30, true) as $label => $rowCount) {
                $items[] = ['label' => (string) $label, 'rows' => $rowCount];
            }

            $out[] = [
                'title'    => $title,
                'distinct' => count($missing[$kind]),
                'rows'     => array_sum($missing[$kind]),
                'items'    => $items,
            ];
        }

        return $out;
    }

    public function importEnroll()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->assertSafeEnrollKey($this->enrollCacheKey);

        if (! Storage::disk('local')->exists($this->enrollCacheKey)) {
            Flux::toast(variant: 'danger', text: 'Preview expired. Please re-upload the file.');
            return;
        }

        $rows = json_decode(Storage::disk('local')->get($this->enrollCacheKey), true) ?: [];

        if ($rows === []) {
            Flux::toast(variant: 'danger', text: 'Nothing to import.');
            return;
        }

        $tStart = microtime(true);
        $ex     = $this->loadEnrollExisting($rows);
        $stats  = ['lecturers' => 0, 'lecturers_updated' => 0, 'students' => 0,
                   'assignments' => 0, 'enrollments' => 0, 'pairings' => 0];

        try {
            DB::transaction(function () use ($rows, $ex, &$stats) {
                $lecturers = $ex['lecturers'];
                $students  = $ex['students'];

                foreach ($rows as $r) {
                    // ---- lecturer: create, or fill in a missing faculty ----
                    $sKey = $r['staff_number'];

                    if (! isset($lecturers[$sKey])) {
                        $user = new User();
                        $user->name  = $r['lecturer_name'];
                        $user->email = null;
                        $user->role  = 'Lecturer';
                        $user->save();

                        $lecturer = Lecturer::create([
                            'staff_number'  => $sKey,
                            'users_id'      => $user->id,
                            'faculty_id'    => $r['faculty_id'],
                            'department_id' => $r['department_id'],
                        ]);

                        $lecturers[$sKey] = ['id' => (int) $lecturer->lecturer_id, 'faculty_id' => $r['faculty_id']];
                        $stats['lecturers']++;
                    } elseif ($lecturers[$sKey]['faculty_id'] === null) {
                        // Backfill faculty on lecturers created before faculty_id existed.
                        Lecturer::where('lecturer_id', $lecturers[$sKey]['id'])
                            ->whereNull('faculty_id')
                            ->update(['faculty_id' => $r['faculty_id']]);

                        $lecturers[$sKey]['faculty_id'] = $r['faculty_id'];
                        $stats['lecturers_updated']++;
                    }

                    // ---- student: create if missing (existing students are left alone) ----
                    $mKey = $this->normalizeKey($r['matric_number']);

                    if (! isset($students[$mKey])) {
                        $user = new User();
                        $user->name  = $r['student_name'];
                        $user->email = null;
                        $user->role  = 'Student';
                        $user->save();

                        $student = Student::create([
                            'matric_number' => $r['matric_number'],
                            'users_id'      => $user->id,
                            'programme_id'  => $r['programme_id'],
                        ]);

                        $students[$mKey] = (int) $student->student_id;
                        $stats['students']++;
                    }
                }

                // ---- only the tuples the database does not have yet ----
                $ta = $se = $sla = [];

                foreach ($rows as $r) {
                    $lid = $lecturers[$r['staff_number']]['id'];
                    $sid = $students[$this->normalizeKey($r['matric_number'])];
                    $c   = $r['course_id'];
                    $ses = $r['session_id'];

                    $taKey = "{$lid}-{$c}-{$ses}";
                    if (! isset($ex['ta'][$taKey]) && ! isset($ta[$taKey])) {
                        $ta[$taKey] = [
                            'lecturer_id' => $lid, 'course_id' => $c,
                            'academic_sessions_id' => $ses, 'assigned_at' => now(),
                        ];
                    }

                    $seKey = "{$sid}-{$c}-{$ses}";
                    if (! isset($ex['se'][$seKey]) && ! isset($se[$seKey])) {
                        $se[$seKey] = ['student_id' => $sid, 'course_id' => $c, 'academic_sessions_id' => $ses];
                    }

                    $slaKey = "{$sid}-{$lid}-{$c}-{$ses}";
                    if (! isset($ex['sla'][$slaKey]) && ! isset($sla[$slaKey])) {
                        $sla[$slaKey] = [
                            'student_id' => $sid, 'lecturer_id' => $lid,
                            'course_id' => $c, 'academic_sessions_id' => $ses,
                        ];
                    }
                }

                foreach (array_chunk(array_values($ta), 1000) as $chunk) {
                    Teaching_Assigment::insert($chunk);
                }
                foreach (array_chunk(array_values($se), 1000) as $chunk) {
                    Subject_Enrollment::insert($chunk);
                }
                foreach (array_chunk(array_values($sla), 1000) as $chunk) {
                    StudentLecturerAssignment::insert($chunk);
                }

                $stats['assignments'] = count($ta);
                $stats['enrollments'] = count($se);
                $stats['pairings']    = count($sla);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            // Unique keys — someone else imported the same rows between preview and import.
            logger()->warning('Enrollment import rolled back', ['error' => $e->getMessage()]);
            Flux::toast(variant: 'danger', text: 'Import cancelled and nothing was saved: the data changed while you were previewing. Re-upload the file to see the current numbers.');
            return;
        }

        logger()->info('Enrollment import done', $stats + [
            'by_user_id' => auth()->id(),
            'seconds'    => round(microtime(true) - $tStart, 2),
            'peak_mb'    => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        Flux::toast(variant: 'success', text: 
            "Import done — {$stats['students']} new students, {$stats['lecturers']} new lecturers"
            . ($stats['lecturers_updated'] ? ", {$stats['lecturers_updated']} lecturers updated" : '')
            . ', ' . number_format($stats['assignments']) . ' teaching assignments, '
            . number_format($stats['enrollments']) . ' enrollments, '
            . number_format($stats['pairings']) . ' pairings added.'
        );

        $this->cancelEnroll();
    }

    public function cancelEnroll(bool $keepFile = false): void
    {
        if ($this->enrollCacheKey
            && preg_match('#^imports/enroll-\d+-[0-9a-f-]{36}\.json$#', $this->enrollCacheKey) === 1) {
            Storage::disk('local')->delete($this->enrollCacheKey);
        }

        $this->reset([
            'enrollCacheKey', 'enrollShowPreview', 'enrollPreview', 'enrollErrors', 'enrollMissing', 'enrollStats',
            'enrollValidCount', 'enrollNewRowCount', 'enrollUnchangedRowCount', 'enrollDuplicateRowCount', 'enrollErrorCount',
        ]);

        if (! $keepFile) {
            $this->reset('enrollFile');
        }
    }

    private function assertSafeEnrollKey(?string $key): void
    {
        abort_unless(
            is_string($key) && preg_match('#^imports/enroll-\d+-[0-9a-f-]{36}\.json$#', $key) === 1,
            403,
            'Invalid import reference.'
        );
    }

    public function cancelLink()
    {
        if ($this->linkCacheKey) {
            Cache::forget($this->linkCacheKey);
        }

        $this->reset([
            'linkFile', 'linkPreview', 'linkCacheKey',
            'linkValidCount', 'linkNewCount',
            'linkErrors', 'linkShowPreview',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.import.import-csv', [
            // Shown in the email section so admin can see who still cannot receive a login code.
            'lecturersWithoutEmail' => Lecturer::whereHas('user', fn ($q) => $q->where(fn ($w) => $w->whereNull('email')->orWhere('email', '')))->count(),
            'studentsWithoutEmail'  => Student::whereHas('user', fn ($q) => $q->where(fn ($w) => $w->whereNull('email')->orWhere('email', '')))->count(),
        ]);
    }
}
