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
use App\Models\Student;
use App\Models\Lecturer;
use App\Models\Department;
use App\Support\Ecampus\CsvFileError;
use App\Support\Ecampus\EcampusWriter;
use App\Support\Ecampus\LecturerCsvPreview;
use App\Support\Ecampus\StudentCsvPreview;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use RuntimeException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;


#[Title('Admin | Import Reference Data')]
class ImportCsv extends Component
{
    use WithFileUploads;

    // --- Faculty section ---
    public $facultyFile;
    // Parsed, valid rows: what importFaculty() writes. #[Locked], like every
    // preview below: the server fills them from the file, the browser can
    // only read them (audit F7, ASVS 5.0.0 2.2.2).
    #[Locked] public $facultyRows = [];
    public $facultyErrors = [];        // rows that failed validation
    public $facultyShowPreview = false;

    // --- Programme section ---
    public $programmeFile;
    #[Locked] public $programmeRows = [];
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
    #[Locked] public $sessionRows = [];
    public $sessionErrors = [];
    public $sessionShowPreview = false;

    // --- Department section ---
    public $departmentFile;
    #[Locked] public $departmentRows = [];
    public $departmentErrors = [];
    public $departmentShowPreview = false;

    // --- e-Campus (week 11): session, students, lecturers ---
    // Same writer as the CLiC fetch (App\Support\Ecampus). The preview — report
    // and plan — lives in a storage file named by a #[Locked] key, never in
    // public properties: a term's file is thousands of rows. Only the session,
    // counts and the file error reach the browser.
    public string $ecampusSession = '';

    public $studentFile;
    #[Locked] public ?string $studentKey = null;
    public bool $studentShowPreview = false;
    public ?string $studentFileError = null;
    public array $studentSummary = [];      // section => counts and reasons, no rows

    public $lecturerFile;
    #[Locked] public ?string $lecturerKey = null;
    public bool $lecturerShowPreview = false;
    public ?string $lecturerFileError = null;
    public array $lecturerSummary = [];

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
            'ecampus_student' => "matric_no,full_name,email,programme_code,course_code\n2552001,NURUL SYAFIQAH BINTI OTHMAN,2552001@student.uis.edu.my,BE02,PBIM3073\n",
            'ecampus_lecturer' => "staff_no,full_name,email,faculty_code,course_code\n1454,KAMARULNIZAM BIN SANI,kamarul@uis.edu.my,S7,PBIM3073\n",
            'department' => "department_code,department_name,faculty_code\nJPA,JABATAN PERAKAUNAN,S7\n",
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

    /* =====================================================================
     * E-CAMPUS — students and lecturers (week 11)
     *
     * Pick the session → upload → preview (nothing written) → apply. The plan
     * is applied exactly as previewed, by the same writer as the CLiC fetch.
     * ===================================================================== */

    /**
     * Session codes an e-Campus file can go into: every code SP3 has, newest
     * first. Also the whitelist for $ecampusSession.
     */
    #[Computed]
    public function ecampusSessions(): Collection
    {
        return DB::table('academic_sessions')
            ->groupBy('session_code')
            ->orderByDesc('session_code')
            ->get([
                'session_code',
                DB::raw('MAX(academic_year) AS academic_year'),
                DB::raw('MAX(term) AS term'),
                DB::raw("MAX(CASE WHEN status = 'Y' THEN 1 ELSE 0 END) AS active"),
            ]);
    }

    public function updatedEcampusSession(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        // A preview belongs to the session it was made for.
        $this->cancelStudents();
        $this->cancelLecturers();

        $this->validate(
            ['ecampusSession' => ['required', 'string', Rule::in($this->ecampusSessions->pluck('session_code')->all())]],
            ['ecampusSession.in' => 'Pick a session that exists in SP3.'],
        );
    }

    public function updatedStudentFile(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->cancelStudents(keepFile: true);
        $this->validate(['studentFile' => 'required|file|extensions:csv,txt|max:20480']);
        $this->previewEcampus('student');
    }

    public function updatedLecturerFile(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->cancelLecturers(keepFile: true);
        $this->validate(['lecturerFile' => 'required|file|extensions:csv,txt|max:5120']);
        $this->previewEcampus('lecturer');
    }

    public function importStudents(): void
    {
        $this->applyEcampus('student');
    }

    public function importLecturers(): void
    {
        $this->applyEcampus('lecturer');
    }

    public function cancelStudents(bool $keepFile = false): void
    {
        $this->forgetEcampusPreview('student', $keepFile);
    }

    public function cancelLecturers(bool $keepFile = false): void
    {
        $this->forgetEcampusPreview('lecturer', $keepFile);
    }

    /** @param 'student'|'lecturer' $kind */
    private function previewEcampus(string $kind): void
    {
        $file    = $kind === 'student' ? $this->studentFile : $this->lecturerFile;
        $session = in_array($this->ecampusSession, $this->ecampusSessions->pluck('session_code')->all(), true)
            ? $this->ecampusSession
            : null;

        if ($session === null) {
            $this->{$kind . 'FileError'} = 'Pick the e-Campus session first, then choose the file again.';

            return;
        }

        try {
            $preview = $kind === 'student'
                ? StudentCsvPreview::fromConfig()->preview($file->getRealPath(), $session)
                : LecturerCsvPreview::fromConfig()->preview($file->getRealPath(), $session);
        } catch (CsvFileError $e) {
            // Written for the admin (missing column, another session…): shown on the page, not in a toast.
            $this->{$kind . 'FileError'} = $e->getMessage();

            return;
        }

        $key = "imports/ecampus-{$kind}-" . auth()->id() . '-' . Str::uuid() . '.json';

        Storage::disk('local')->put($key, json_encode([
            'session'  => $session,
            'sections' => $preview['sections'],
            'plan'     => $preview['plan'],
        ]));

        $this->{$kind . 'Key'}         = $key;
        $this->{$kind . 'Summary'}     = array_map(
            fn (array $s) => Arr::only($s, ['label', 'new', 'updated', 'unchanged', 'removed', 'skipped', 'skip_kinds', 'flag_kinds']),
            $preview['sections'],
        );
        $this->{$kind . 'ShowPreview'} = true;

        $changes = array_sum(array_map('count', $preview['plan']));

        Flux::toast(text: $changes > 0 ? 'Preview ready. Nothing is written until you click Import.' : 'Nothing to change: SP3 already matches this file.');
    }

    /** @param 'student'|'lecturer' $kind */
    private function applyEcampus(string $kind): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $key = $this->{$kind . 'Key'};
        $this->assertSafeEcampusKey($kind, $key, (int) auth()->id());

        $stored = json_decode((string) Storage::disk('local')->get($key), true);

        abort_unless(is_array($stored) && isset($stored['plan'], $stored['session']), 403, 'Invalid import reference.');

        if ($stored['session'] !== $this->ecampusSession) {
            $this->forgetEcampusPreview($kind);
            Flux::toast(variant: 'danger', text: 'The session changed after the preview. Choose the file again.');

            return;
        }

        try {
            $result = (new EcampusWriter())->apply($stored['plan']);
        } catch (RuntimeException $e) {
            // e.g. a programme or course deleted since the preview. Logged, never shown: it may hold SQL.
            report($e);
            $this->forgetEcampusPreview($kind);
            Flux::toast(variant: 'danger', heading: 'Nothing was imported', text: 'SP3 changed since the preview. Choose the file again for a fresh preview.');

            return;
        }

        logger()->info("e-Campus {$kind} CSV applied", ['session' => $stored['session'], 'by' => auth()->id()] + $result);

        $this->forgetEcampusPreview($kind);

        Flux::toast(
            variant: 'success',
            heading: ($kind === 'student' ? 'Students' : 'Lecturers') . " imported for {$stored['session']}",
            text: $result === []
                ? 'Nothing needed changing.'
                : collect($result)->map(fn ($n, $what) => number_format($n) . ' ' . str_replace('_', ' ', $what))->implode(' · '),
        );
    }

    /** @param 'student'|'lecturer' $kind */
    private function forgetEcampusPreview(string $kind, bool $keepFile = false): void
    {
        $key = $this->{$kind . 'Key'};

        // Only ever delete a file this page itself named.
        if (is_string($key) && preg_match(self::ecampusKeyPattern($kind, (int) auth()->id()), $key) === 1) {
            Storage::disk('local')->delete($key);
        }

        $this->reset(array_merge(
            [$kind . 'Key', $kind . 'ShowPreview', $kind . 'FileError', $kind . 'Summary'],
            $keepFile ? [] : [$kind . 'File'],
        ));
    }

    /** The stored preview of an e-Campus import, for the page (never sent to the browser). */
    #[Computed]
    public function studentReport(): array
    {
        return $this->storedSections('student');
    }

    #[Computed]
    public function lecturerReport(): array
    {
        return $this->storedSections('lecturer');
    }

    /** @param 'student'|'lecturer' $kind */
    private function storedSections(string $kind): array
    {
        $key = $this->{$kind . 'Key'};

        if (! is_string($key) || preg_match(self::ecampusKeyPattern($kind, (int) auth()->id()), $key) !== 1 || ! Storage::disk('local')->exists($key)) {
            return [];
        }

        return (array) (json_decode((string) Storage::disk('local')->get($key), true)['sections'] ?? []);
    }

    /** Only this admin's own preview file, of this kind, in imports/. */
    private function assertSafeEcampusKey(string $kind, ?string $key, int $userId): void
    {
        abort_unless(
            in_array($kind, ['student', 'lecturer'], true)
                && is_string($key)
                && preg_match(self::ecampusKeyPattern($kind, $userId), $key) === 1,
            403,
            'Invalid import reference.'
        );
    }

    private static function ecampusKeyPattern(string $kind, int $userId): string
    {
        return '#^imports/ecampus-' . preg_quote($kind, '#') . '-' . $userId
            . '-[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.json$#D';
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
            // Shown in the e-Campus steps: who still cannot receive a sign-in code.
            'lecturersWithoutEmail' => Lecturer::whereHas('user', fn ($q) => $q->where(fn ($w) => $w->whereNull('email')->orWhere('email', '')))->count(),
            'studentsWithoutEmail'  => Student::whereHas('user', fn ($q) => $q->where(fn ($w) => $w->whereNull('email')->orWhere('email', '')))->count(),
        ]);
    }
}
