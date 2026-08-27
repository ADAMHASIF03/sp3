<?php

namespace App\Livewire\Admin\Import;

use App\Models\Faculty;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Title;
use Masmerise\Toaster\Toaster;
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
    public $enrollFile;
    public $enrollRows = [];
    public $enrollErrors = [];
    public $enrollShowPreview = false;
    #[Locked] public ?string $enrollCacheKey = null;

    public array $enrollPreview = [];
    public int $enrollValidCount = 0;
    public int $enrollErrorCount = 0;
    public int $enrollStudentCount = 0;
    public int $enrollLecturerCount = 0;
    public int $enrollCourseCount = 0;

    // --- Department section ---
    public $departmentFile;
    public $departmentRows = [];
    public $departmentErrors = [];
    public $departmentShowPreview = false;

    // --- Date of birth (identity verification) section ---
    public $identityFile;
    public $identityRows = [];
    public $identityErrors = [];
    public $identityShowPreview = false;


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
            $header = fgetcsv($handle);

            if ($header === false) {
                return;
            }

            $idx = array_flip(array_map(fn ($h) => strtolower(trim($h)), $header));

            $lineNumber = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;
                yield $lineNumber => ['row' => $row, 'idx' => $idx];
            }
        } finally {
            fclose($handle);
        }
    }
    private function parseFaculty()
    {
        $this->facultyRows = [];
        $this->facultyErrors = [];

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
                $this->facultyRows[] = $data;
            } else {
                $this->facultyErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
            }
        }

        if (count($this->facultyRows) > 0) {
            $this->facultyShowPreview = true;
            Toaster::success(count($this->facultyRows) . ' valid faculty rows found.');
        }
        if (count($this->facultyErrors) > 0) {
            Toaster::warning(count($this->facultyErrors) . ' rows have errors.');
        }
    }

    public function importFaculty()
    {
        if (empty($this->facultyRows)) {
            Toaster::error('No valid rows to import.');
            return;
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use (&$created, &$updated) {
            foreach ($this->facultyRows as $row) {
                $faculty = Faculty::updateOrCreate(
                    ['faculty_code' => $row['faculty_code']],   // match on this
                    ['faculty_name' => $row['faculty_name']]    // update/set this
                );

                $faculty->wasRecentlyCreated ? $created++ : $updated++;
            }
        });

        Toaster::success("Faculty import done: {$created} created, {$updated} updated.");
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
            Toaster::success(count($this->programmeRows) . ' valid programme rows found.');
        }
        if (count($this->programmeErrors) > 0) {
            Toaster::warning(count($this->programmeErrors) . ' rows have errors.');
        }
    }

    public function importProgramme()
    {
        if (empty($this->programmeRows)) {
            Toaster::error('No valid rows to import.');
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

        Toaster::success("Programme import done: {$created} created, {$updated} updated.");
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
            'enrollment' => "session_code,course_code,staff_number,lecturer_name,lecturer_faculty_code,matric_number,student_name,programme_code,lecturer_department_code\n1271,PBIM3073,1454,KAMARULNIZAM BIN SANI,S7,23BE02223,NURUL SYAFIQAH BINTI OTHMAN,BE02,JPA\n",
            'department' => "department_code,department_name,faculty_code\nJPA,JABATAN PERAKAUNAN,S7\n",
            'identity' => "type,identifier,date_of_birth\nstudent,23BE02223,2003-05-14\nlecturer,1454,1985-11-02\n",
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
            Toaster::success(count($rows) . ' valid course rows found.');
        }

        if (count($this->courseErrors) > 0) {
            Toaster::warning(count($this->courseErrors) . ' rows have errors.');
        }
    }

    public function importCourse()
    {
        if (! $this->courseCacheKey) {
            Toaster::error('No valid rows to import.');
            return;
        }

        $rows = Cache::get($this->courseCacheKey);

        if (! $rows) {
            Toaster::error('Preview expired. Please re-upload the file.');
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

        Toaster::success("Course import done: {$newCount} created, {$updateCount} updated.");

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
            Toaster::success(count($rows) . ' valid links found.');
        }

        if (count($this->linkErrors) > 0) {
            Toaster::warning(count($this->linkErrors) . ' rows have errors.');
        }

        logger()->info('LINK 8 TOTAL', [
            's' => round(microtime(true) - $tStart, 3),
            'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);
    }

    public function importLink()
    {
        if (! $this->linkCacheKey) {
            Toaster::error('No valid rows to import.');
            return;
        }

        $rows = Cache::get($this->linkCacheKey);

        if (! $rows) {
            Toaster::error('Preview expired. Please re-upload the file.');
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

        Toaster::success("Links: {$newCount} created, {$existingCount} already existed.");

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
            $data['programme_type_id'] = $typeId;
            $data['is_new'] = ! $existing->has($this->normalizeKey($data['session_code']) . '-' . $typeId);
            $this->sessionRows[] = $data;
        } else {
            $this->sessionErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
        }
    }

    if (count($this->sessionRows) > 0) {
        $this->sessionShowPreview = true;
        Toaster::success(count($this->sessionRows) . ' valid session rows found.');
    }
    if (count($this->sessionErrors) > 0) {
        Toaster::warning(count($this->sessionErrors) . ' rows have errors.');
    }
    logger()->info('SESSION dates', [
    'raw' => $row[4] ?? '',
    'parsed' => $data['start_date'],
    ]);
}

public function importSession()
{
    if (empty($this->sessionRows)) {
        Toaster::error('No valid rows to import.');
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

    Toaster::success("Session import done: {$created} created, {$updated} updated.");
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
            $data['faculty_id'] = $facultyId;
            $data['is_new'] = ! $existing->has($this->normalizeKey($data['department_code']));
            $this->departmentRows[] = $data;
        } else {
            $this->departmentErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
        }
    }

    if (count($this->departmentRows) > 0) {
        $this->departmentShowPreview = true;
        Toaster::success(count($this->departmentRows) . ' valid department rows found.');
    }
    if (count($this->departmentErrors) > 0) {
        Toaster::warning(count($this->departmentErrors) . ' rows have errors.');
    }
}

public function importDepartment()
{
    if (empty($this->departmentRows)) {
        Toaster::error('No valid rows to import.');
        return;
    }

    $created = 0; $updated = 0;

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

    Toaster::success("Department import done: {$created} created, {$updated} updated.");
    $this->reset(['departmentFile', 'departmentRows', 'departmentErrors', 'departmentShowPreview']);
}

public function updatedIdentityFile()
{
    $this->validate(['identityFile' => 'required|file|mimes:csv,txt|max:2048']);
    $this->parseIdentity();
}

/**
 * matric_number/staff_number are how Login already resolves a person
 * (see Login::identify), so DOB import matches the same way rather
 * than trusting a users_id from the file.
 */
private function parseIdentity()
{
    $this->identityRows = [];
    $this->identityErrors = [];

    $studentMap = Student::pluck('users_id', 'matric_number')
        ->mapWithKeys(fn ($usersId, $matric) => [$this->normalizeKey($matric) => $usersId]);
    $lecturerMap = Lecturer::pluck('users_id', 'staff_number')
        ->mapWithKeys(fn ($usersId, $staff) => [$this->normalizeKey($staff) => $usersId]);

    $csv = array_map('str_getcsv', file($this->identityFile->getRealPath()));
    array_shift($csv);

    foreach ($csv as $index => $row) {
        $rowNumber = $index + 2;
        if (empty(array_filter($row))) continue;

        $data = [
            'type'          => strtolower(trim($row[0] ?? '')),
            'identifier'    => trim($row[1] ?? ''),
            'date_of_birth' => trim($row[2] ?? ''),
            'row_number'    => $rowNumber,
        ];

        $errors = [];

        if (! in_array($data['type'], ['student', 'lecturer'], true)) {
            $errors[] = "Type must be 'student' or 'lecturer', got '{$data['type']}'";
        }

        if ($data['identifier'] === '') {
            $errors[] = 'Matric/staff number is required';
        }

        $usersId = null;
        if ($data['identifier'] !== '' && in_array($data['type'], ['student', 'lecturer'], true)) {
            $usersId = $data['type'] === 'student'
                ? ($studentMap[$this->normalizeKey($data['identifier'])] ?? null)
                : ($lecturerMap[$this->normalizeKey($data['identifier'])] ?? null);

            if (! $usersId) {
                $errors[] = ucfirst($data['type']) . " '{$data['identifier']}' not found — import {$data['type']}s first";
            }
        }

        if ($data['date_of_birth'] === '') {
            $errors[] = 'Date of birth is required';
        } else {
            try {
                $parsed = \Carbon\Carbon::parse($data['date_of_birth']);
                if ($parsed->isFuture()) {
                    $errors[] = 'Date of birth cannot be in the future';
                }
                $data['date_of_birth'] = $parsed->format('Y-m-d');
            } catch (\Exception $e) {
                $errors[] = "Invalid date of birth: '{$data['date_of_birth']}'";
            }
        }

        if (empty($errors)) {
            $data['users_id'] = $usersId;
            $this->identityRows[] = $data;
        } else {
            $this->identityErrors[] = ['row' => $rowNumber, 'data' => $data, 'errors' => $errors];
        }
    }

    if (count($this->identityRows) > 0) {
        $this->identityShowPreview = true;
        Toaster::success(count($this->identityRows) . ' valid date-of-birth rows found.');
    }
    if (count($this->identityErrors) > 0) {
        Toaster::warning(count($this->identityErrors) . ' rows have errors.');
    }
}

public function importIdentity()
{
    if (empty($this->identityRows)) {
        Toaster::error('No valid rows to import.');
        return;
    }

    $updated = 0;

    DB::transaction(function () use (&$updated) {
        foreach ($this->identityRows as $row) {
            User::where('id', $row['users_id'])->update(['date_of_birth' => $row['date_of_birth']]);
            $updated++;
        }
    });

    Toaster::success("Date of birth import done: {$updated} account(s) updated.");
    $this->reset(['identityFile', 'identityRows', 'identityErrors', 'identityShowPreview']);
}
public function importEnroll()
{
    abort_unless(auth()->user()?->isAdmin(), 403);
    $this->assertSafeEnrollKey($this->enrollCacheKey);

    if (! Storage::disk('local')->exists($this->enrollCacheKey)) {
            Toaster::error('Preview expired. Please re-upload the file.');
            return;
        }

    if (! $this->enrollCacheKey || ! Storage::disk('local')->exists($this->enrollCacheKey)) {
        Toaster::error('Preview expired. Please re-upload the file.');
        return;
    }

    $tStart = microtime(true);

    $rows = json_decode(Storage::disk('local')->get($this->enrollCacheKey), true);

    if (empty($rows)) {
        Toaster::error('No valid rows to import.');
        return;
    }

    logger()->info('IMP 0 loaded', ['rows' => count($rows)]);

    $stats = ['lecturers' => 0, 'students' => 0, 'assignments' => 0, 'enrollments' => 0, 'pairings' => 0];

    DB::transaction(function () use ($rows, &$stats) {

        // ---- Resolve lecturers in bulk ----
        $t = microtime(true);
        $lecturerRows = [];
        foreach ($rows as $r) {
            $lecturerRows[$r['staff_number']] = [
                'name' => $r['lecturer_name'],
                'department_id' => $r['department_id'],
            ];
        }

        $existingLecturers = Lecturer::whereIn('staff_number', array_keys($lecturerRows))
            ->pluck('lecturer_id', 'staff_number');

        foreach ($lecturerRows as $staff => $info) {
            if ($existingLecturers->has($staff)) continue;

            $user = new User();
            $user->name  = $info['name'];
            $user->email = null;
            $user->role  = 'Lecturer';
            $user->save();

            $lecturer = Lecturer::create([
                'staff_number' => $staff,
                'users_id' => $user->id,
                'department_id' => $info['department_id'],
            ]);
            $existingLecturers[$staff] = $lecturer->lecturer_id;
            $stats['lecturers']++;
        }
        logger()->info('IMP 1 lecturers', ['s' => round(microtime(true) - $t, 2)]);

        // ---- Resolve students in bulk ----
        $t = microtime(true);
        $studentRows = [];
        foreach ($rows as $r) {
            $studentRows[$r['matric_number']] = [
                'name' => $r['student_name'],
                'programme_id' => $r['programme_id'],
            ];
        }

        $existingStudents = Student::whereIn('matric_number', array_keys($studentRows))
            ->pluck('student_id', 'matric_number');

        foreach ($studentRows as $matric => $info) {
            if ($existingStudents->has($matric)) continue;

            $user = new User();
            $user->name  = $info['name'];
            $user->email = null;
            $user->role  = 'Student';
            $user->save();

            $student = Student::create([
                'matric_number' => $matric,
                'users_id' => $user->id,
                'programme_id' => $info['programme_id'],
            ]);

            $existingStudents[$matric] = $student->student_id;
            $stats['students']++;
        }
        logger()->info('IMP 2 students', ['s' => round(microtime(true) - $t, 2)]);

        // ---- Build deduped tuples ----
        $t = microtime(true);
        $ta = []; $se = []; $sla = [];

        foreach ($rows as $r) {
            $lecturerId = $existingLecturers[$r['staff_number']];
            $studentId  = $existingStudents[$r['matric_number']];
            $courseId   = $r['course_id'];
            $sessionId  = $r['session_id'];

            $ta["{$lecturerId}-{$courseId}-{$sessionId}"] = [
                'lecturer_id' => $lecturerId,
                'course_id' => $courseId,
                'academic_sessions_id' => $sessionId,
                'assigned_at' => now(),
            ];

            $se["{$studentId}-{$courseId}-{$sessionId}"] = [
                'student_id' => $studentId,
                'course_id' => $courseId,
                'academic_sessions_id' => $sessionId,
            ];

            $sla["{$studentId}-{$lecturerId}-{$courseId}-{$sessionId}"] = [
                'student_id' => $studentId,
                'lecturer_id' => $lecturerId,
                'course_id' => $courseId,
                'academic_sessions_id' => $sessionId,
            ];
        }
        logger()->info('IMP 3 tuples', [
            's' => round(microtime(true) - $t, 2),
            'ta' => count($ta), 'se' => count($se), 'sla' => count($sla),
        ]);

        // ---- Chunked upserts ----
        $t = microtime(true);

        collect($ta)->values()->chunk(1000)->each(fn ($c) =>
            Teaching_Assigment::upsert($c->all(),
                ['lecturer_id', 'course_id', 'academic_sessions_id'],
                ['assigned_at'])
        );

        collect($se)->values()->chunk(1000)->each(fn ($c) =>
            Subject_Enrollment::upsert($c->all(),
                ['student_id', 'course_id', 'academic_sessions_id'],
                ['student_id'])
        );

        collect($sla)->values()->chunk(1000)->each(fn ($c) =>
            StudentLecturerAssignment::upsert($c->all(),
                ['student_id', 'lecturer_id', 'course_id', 'academic_sessions_id'],
                ['student_id'])
        );

        $stats['assignments'] = count($ta);
        $stats['enrollments'] = count($se);
        $stats['pairings']    = count($sla);

        logger()->info('IMP 4 upserts', ['s' => round(microtime(true) - $t, 2)]);
    });

    Storage::disk('local')->delete($this->enrollCacheKey);

    logger()->info('IMP 5 TOTAL', [
        's' => round(microtime(true) - $tStart, 2),
        'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
    ]);

    Toaster::success(
        "Import done — {$stats['lecturers']} new lecturers, {$stats['students']} new students, "
        . number_format($stats['assignments']) . " teaching assignments, "
        . number_format($stats['enrollments']) . " enrollments, "
        . number_format($stats['pairings']) . " pairings."
    );

    $this->reset([
        'enrollFile', 'enrollPreview', 'enrollCacheKey',
        'enrollValidCount', 'enrollErrorCount',
        'enrollStudentCount', 'enrollLecturerCount', 'enrollCourseCount',
        'enrollErrors', 'enrollShowPreview',
    ]);
}

    private function assertSafeEnrollKey(?string $key): void
        {
            abort_unless(
                is_string($key)
                    && preg_match('#^imports/enroll-\d+-[0-9a-f-]{36}\.json$#', $key) === 1,
                403,
                'Invalid import reference.'
            );
        }

public function updatedEnrollFile()
{
    try {
        $this->validate(['enrollFile' => 'required|file|extensions:csv,txt|max:20480']);
    } catch (\Illuminate\Validation\ValidationException $e) {
        Toaster::error(collect($e->errors())->flatten()->implode(' | '));
        throw $e;
    }
    $this->parseEnroll();
}

    private function parseEnroll()
    {
        $tStart = microtime(true);
        logger()->info('ENR 0 start', ['limit' => ini_get('memory_limit')]);

        $this->reset([
            'enrollPreview', 'enrollCacheKey', 'enrollValidCount', 'enrollErrorCount',
            'enrollStudentCount', 'enrollLecturerCount', 'enrollCourseCount',
        ]);
        $this->enrollErrors = [];

        $rows = [];
        $lineCount = 0;
        $errorCount = 0;
        $blankCount = 0;

        $students = [];
        $lecturers = [];
        $courses = [];


        $t = microtime(true);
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
        logger()->info('ENR 1 lookups', ['s' => round(microtime(true) - $t, 3)]);

        $t = microtime(true);

        foreach ($this->readCsv($this->enrollFile->getRealPath()) as $rowNumber => $entry) {
            $lineCount++;
            $row = $entry['row'];
            $idx = $entry['idx'];


            if (empty(array_filter($row))) { $blankCount++; continue; }

            $data = [
                'session_code'             => trim($row[$idx['semester_id'] ?? 0] ?? ''),
                'course_code'              => trim($row[$idx['course_code'] ?? 1] ?? ''),
                'staff_number'             => trim($row[$idx['staff_no'] ?? 2] ?? ''),
                'lecturer_name'            => trim($row[$idx['lecturer_name'] ?? 3] ?? ''),
                'lecturer_faculty_code'    => trim($row[$idx['lecturer_faculty'] ?? 4] ?? ''),
                'matric_number'            => trim($row[$idx['matric_no'] ?? 5] ?? ''),
                'student_name'             => trim($row[$idx['student_name'] ?? 6] ?? ''),
                'programme_code'           => trim($row[$idx['program_code'] ?? 7] ?? ''),
                'lecturer_department_name' => trim($row[$idx['jbtn'] ?? 8] ?? ''),
                'row_number'               => $rowNumber,
            ];

            $errors = [];

            foreach (['session_code', 'course_code', 'staff_number', 'lecturer_name',
                    'matric_number', 'student_name', 'programme_code',
                    'lecturer_department_name'] as $field) {
                if ($data[$field] === '') {
                    $errors[] = str_replace('_', ' ', ucfirst($field)) . ' is required';
                }
            }

            $courseId = $courseMap[$this->normalizeKey($data['course_code'])] ?? null;
            if ($data['course_code'] !== '' && ! $courseId) {
                $errors[] = "Course '{$data['course_code']}' not found";
            }

            $prog = $progMap[$this->normalizeKey($data['programme_code'])] ?? null;
            if ($data['programme_code'] !== '' && ! $prog) {
                $errors[] = "Programme '{$data['programme_code']}' not found";
            }

            $sessionId = null;
            if ($prog && $data['session_code'] !== '') {
                $key = $this->normalizeKey($data['session_code']) . '-' . $prog['type_id'];
                $sessionId = $sessionMap[$key] ?? null;
                if (! $sessionId) {
                    $errors[] = "Session '{$data['session_code']}' not found for this programme type";
                }
            }

            $csvFacultyId = $facultyMap[$this->normalizeKey($data['lecturer_faculty_code'])] ?? null;
            if ($data['lecturer_faculty_code'] !== '' && ! $csvFacultyId) {
                $errors[] = "Faculty '{$data['lecturer_faculty_code']}' not found";
            }

            $dept = null;
            if ($csvFacultyId && $data['lecturer_department_name'] !== '') {
                $key = $csvFacultyId . '|' . $this->normalizeKey($data['lecturer_department_name']);
                $dept = $deptByName[$key] ?? null;
                if (! $dept) {
                    $errors[] = "Department '{$data['lecturer_department_name']}' not found under faculty '{$data['lecturer_faculty_code']}'";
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
            $data['faculty_id']    = $dept['faculty_id'] ?? null;
            $data['department_id'] = $dept['id'] ?? null;

            $students[$this->normalizeKey($data['matric_number'])] = true;
            $lecturers[$this->normalizeKey($data['staff_number'])] = true;
            $courses[$this->normalizeKey($data['course_code'])] = true;

            $rows[] = $data;
        }

        logger()->info('ENR 2 loop', [
            's' => round(microtime(true) - $t, 3),
            'lines' => $lineCount,
            'valid' => count($rows),
            'errors' => $errorCount,
            'blanks' => $blankCount,
            'mem_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);

        if (count($rows) > 0) {
            $this->enrollCacheKey = 'imports/enroll-' . auth()->id() . '-' . str()->uuid() . '.json';
            Storage::disk('local')->put($this->enrollCacheKey, json_encode($rows));

            $this->enrollPreview       = array_slice($rows, 0, 50);
            $this->enrollValidCount    = count($rows);
            $this->enrollStudentCount  = count($students);
            $this->enrollLecturerCount = count($lecturers);
            $this->enrollCourseCount   = count($courses);
            $this->enrollShowPreview   = true;
        }

        $this->enrollErrorCount = $errorCount;

        logger()->info('ENR 4 TOTAL', [
            's' => round(microtime(true) - $tStart, 3),
            'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);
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
        return view('livewire.admin.import.import-csv');
    }
}
