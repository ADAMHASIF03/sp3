<?php

namespace App\Livewire\Lecturer;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Lecturer;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\ProgrammeType;
use App\Models\Subject;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Models\Subject_Enrollment;
use App\Models\Teaching_Assigment;

class AddStudentToSubject extends Component
{
    use WithFileUploads;

    // Target
    public ?int $subjectId  = null;
    public ?int $semesterId = null;          // only pre-set when locked from a row
    public bool $locked = false;

    // 'existing' (pick any subject) | 'new' (create one)
    public string $mode = 'existing';

    // Search boxes
    public string $subjectSearch = '';
    public string $courseSearch = '';

    // NEW path
    public string $courseChoice = '';        // course_id (as string), or '__new__'
    public string $newCourseName = '';
    public string $newCourseCode = '';
    public ?int $newCourseFacultyId = null;
    public ?int $newCourseProgrammeTypeId = null;
    public string $newSubjectName = '';
    public string $newSubjectCode = '';

    // Shared
    public $studentFile;
    public ?int $lecturerId = null;

    public function mount($subject_id = null, $semester_id = null): void
    {
        $lecturer = Lecturer::where('users_id', Auth::id())->first();
        $this->lecturerId = $lecturer?->lecturer_id;
        $this->newCourseFacultyId = $lecturer?->faculty_id;

        if ($subject_id && $semester_id) {
            $this->subjectId  = (int) $subject_id;
            $this->semesterId = (int) $semester_id;
            $this->locked     = true;
        }
    }

    /* ---------- Lists ---------- */

    /** Every subject, with its course's programme type name (one query, no relationship needed) */
    public function getAllSubjectsProperty()
    {
        return Subject::query()
            ->leftJoin('courses', 'subject.courses_id', '=', 'courses.courses_id')
            ->leftJoin('programme_types', 'courses.programme_type_id', '=', 'programme_types.id')
            ->select(
                'subject.subject_id',
                'subject.subject_name',
                'subject.subject_code',
                'subject.courses_id',
                'programme_types.name as programme_type_name'
            )
            ->orderBy('subject.subject_name')
            ->get();
    }

    public function getFilteredSubjectsProperty()
    {
        $subjects = $this->allSubjects;

        if (trim($this->subjectSearch) === '') {
            return $subjects;
        }

        $term = strtolower(trim($this->subjectSearch));

        return $subjects->filter(fn ($s) =>
            str_contains(strtolower($s->subject_name ?? ''), $term)
            || str_contains(strtolower($s->subject_code ?? ''), $term)
        );
    }

    public function getCoursesProperty()
    {
        return Course::orderBy('courses_name')->get();
    }

    public function getFilteredCoursesProperty()
    {
        $courses = $this->courses;

        if (trim($this->courseSearch) === '') {
            return $courses;
        }

        $term = strtolower(trim($this->courseSearch));

        return $courses->filter(fn ($c) =>
            str_contains(strtolower($c->courses_name ?? ''), $term)
            || str_contains(strtolower($c->courses_code ?? ''), $term)
        );
    }

    public function getFacultiesProperty()
    {
        return Faculty::orderBy('faculty_name')->get();
    }

    public function getProgrammeTypesProperty()
    {
        return ProgrammeType::orderBy('name')->get();
    }

    /* ---------- Selection ---------- */

    public function selectSubject(int $subjectId): void
    {
        $this->subjectId = $subjectId;
    }

    public function selectCourse(int $courseId): void
    {
        $this->courseChoice = (string) $courseId;
    }

    /* ---------- Live resolution ---------- */

    public function getSubjectProperty()
    {
        return $this->subjectId ? Subject::find($this->subjectId) : null;
    }

    /** The active semester the current choice resolves to */
    public function getResolvedSemesterProperty()
    {
        // Locked → semester came straight from the row
        if ($this->locked) {
            return $this->semesterId ? Semester::find($this->semesterId) : null;
        }

        // Otherwise derive from a programme type
        $programmeTypeId = null;

        if ($this->mode === 'existing') {
            if ($this->subjectId) {
                $subject = Subject::find($this->subjectId);
                $programmeTypeId = $subject
                    ? Course::find($subject->courses_id)?->programme_type_id
                    : null;
            }
        } else { // new mode
            if ($this->courseChoice === '__new__') {
                $programmeTypeId = $this->newCourseProgrammeTypeId;
            } elseif ($this->courseChoice !== '') {
                $programmeTypeId = Course::find($this->courseChoice)?->programme_type_id;
            }
        }

        if (! $programmeTypeId) {
            return null;
        }

        return Semester::where('programme_type_id', $programmeTypeId)
            ->where('status', 'Y')
            ->first();
    }

    public function getCanUploadProperty(): bool
    {
        if ($this->locked) {
            return (bool) ($this->subjectId && $this->semesterId);
        }

        if ($this->mode === 'existing') {
            return $this->subjectId !== null && $this->resolvedSemester !== null;
        }

        // new mode
        $hasCourse = $this->courseChoice === '__new__'
            ? ($this->newCourseName && $this->newCourseCode && $this->newCourseFacultyId && $this->newCourseProgrammeTypeId)
            : ($this->courseChoice !== '');

        $hasSubject = $this->newSubjectName && $this->newSubjectCode;

        return $hasCourse && $hasSubject && $this->resolvedSemester !== null;
    }

    /* ---------- Template ---------- */

    public function downloadTemplate()
    {
        $csv = "matric_number,student_name\n"
             . "23BE02223,NURUL SYAFIQAH BINTI OTHMAN\n"
             . "23BE02243,NUR LUBNA ARIFA BINTI AHMAD TARMIZI\n";

        return response()->streamDownload(
            fn () => print($csv),
            'student_template.csv',
            ['Content-Type' => 'text/csv']
        );
    }

    /* ---------- Save ---------- */

    public function save()
    {
        // ===== LOCKED: subject + semester known from the row =====
        if ($this->locked) {
            $this->validate([
                'subjectId'   => 'required',
                'semesterId'  => 'required',
                'studentFile' => 'required|file|mimes:csv,txt',
            ], ['studentFile.mimes' => 'Please upload a .csv file.']);

            $subject = Subject::findOrFail($this->subjectId);

            [$created, $skipped] = DB::transaction(
                fn () => $this->runEnrolment($subject, $this->semesterId)
            );

            session()->flash('success', "Done — {$created} student(s) enrolled, {$skipped} skipped.");
            $this->reset('studentFile');
            return;
        }

        // ===== EXISTING: pick any subject, derive the active semester =====
        if ($this->mode === 'existing') {
            $this->validate([
                'subjectId'   => 'required',
                'studentFile' => 'required|file|mimes:csv,txt',
            ], [
                'subjectId.required' => 'Please choose a subject first.',
                'studentFile.mimes'  => 'Please upload a .csv file.',
            ]);

            try {
                [$created, $skipped] = DB::transaction(function () {
                    $subject  = Subject::findOrFail($this->subjectId);
                    $course   = Course::findOrFail($subject->courses_id);
                    $semester = Semester::where('programme_type_id', $course->programme_type_id)
                        ->where('status', 'Y')->first();

                    if (! $semester) {
                        throw new \RuntimeException('NO_ACTIVE_SEMESTER');
                    }

                    return $this->runEnrolment($subject, $semester->semester_id);
                });
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'NO_ACTIVE_SEMESTER') {
                    $this->addError('subjectId', "No active semester is set for this subject's programme type. Ask the admin to activate one.");
                    return;
                }
                throw $e;
            }

            session()->flash('success', "Done — {$created} student(s) enrolled, {$skipped} skipped.");
            $this->reset('studentFile');
            return;
        }

        // ===== NEW: create course (maybe) + subject, then enrol =====
        $rules = [
            'courseChoice'   => 'required',
            'newSubjectName' => 'required|string',
            'newSubjectCode' => 'required|string',
            'studentFile'    => 'required|file|mimes:csv,txt',
        ];

        if ($this->courseChoice === '__new__') {
            $rules['newCourseName']            = 'required|string';
            $rules['newCourseCode']            = 'required|string';
            $rules['newCourseFacultyId']       = 'required';
            $rules['newCourseProgrammeTypeId'] = 'required';
        }

        $this->validate($rules, [
            'courseChoice.required' => 'Please choose a course (or add a new one).',
            'studentFile.mimes'     => 'Please upload a .csv file.',
        ]);

        try {
            [$created, $skipped, $subjectName] = DB::transaction(function () {

                if ($this->courseChoice === '__new__') {
                    $course = Course::firstOrCreate(
                        ['courses_code' => strtoupper(trim($this->newCourseCode))],
                        [
                            'courses_name'      => trim($this->newCourseName),
                            'faculty_id'        => $this->newCourseFacultyId,
                            'programme_type_id' => $this->newCourseProgrammeTypeId,
                        ]
                    );
                } else {
                    $course = Course::findOrFail($this->courseChoice);
                }

                $semester = Semester::where('programme_type_id', $course->programme_type_id)
                    ->where('status', 'Y')->first();

                if (! $semester) {
                    throw new \RuntimeException('NO_ACTIVE_SEMESTER');
                }

                $subject = Subject::firstOrCreate(
                    ['subject_code' => strtoupper(trim($this->newSubjectCode))],
                    ['subject_name' => trim($this->newSubjectName), 'courses_id' => $course->courses_id]
                );

                [$c, $s] = $this->runEnrolment($subject, $semester->semester_id);

                return [$c, $s, $subject->subject_name];
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'NO_ACTIVE_SEMESTER') {
                $this->addError('courseChoice', "No active semester is set for this course's programme type. Ask the admin to activate one, then try again.");
                return;
            }
            throw $e;
        }

        session()->flash('success', "Created \"{$subjectName}\" and enrolled {$created} student(s), {$skipped} skipped.");
        $this->reset(['studentFile', 'newSubjectName', 'newSubjectCode', 'newCourseName', 'newCourseCode', 'courseChoice']);
    }

    /* ---------- Shared helpers ---------- */

    private function readStudentLines(): array
    {
        $path  = $this->studentFile->getRealPath();
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if (isset($lines[0])) {
            $lines[0] = preg_replace('/^\x{FEFF}/u', '', $lines[0]);
        }

        return $lines ?: [];
    }

    /** Assumes it runs inside a DB transaction. Returns [created, skipped]. */
    private function runEnrolment(Subject $subject, int $semesterId): array
    {
        $lines   = $this->readStudentLines();
        $created = 0;
        $skipped = 0;

        Teaching_Assigment::firstOrCreate(
            [
                'lecturer_id' => $this->lecturerId,
                'subject_id'  => $subject->subject_id,
                'semester_id' => $semesterId,
            ],
            ['assigned_at' => now()]
        );

        foreach ($lines as $i => $line) {
            $cols = str_getcsv($line);

            if ($i === 0 && stripos($cols[0] ?? '', 'matric') !== false) {
                continue;
            }

            $matric = trim($cols[0] ?? '');
            $name   = trim($cols[1] ?? '');

            if ($matric === '') {
                $skipped++;
                continue;
            }

            $user = User::firstOrCreate(
                ['email' => $matric . '@student.uis.edu.my'],
                ['name'  => $name !== '' ? $name : $matric, 'role' => 'Student']
            );

            $student = Student::firstOrCreate(
                ['matric_number' => $matric],
                ['courses_id' => $subject->courses_id, 'users_id' => $user->id]
            );

            $enrollment = Subject_Enrollment::firstOrCreate([
                'student_id'  => $student->student_id,
                'subject_id'  => $subject->subject_id,
                'semester_id' => $semesterId,
            ]);

            $enrollment->wasRecentlyCreated ? $created++ : $skipped++;
        }

        return [$created, $skipped];
    }

    public function updatedNewCourseCode($value)
    {
        $normalized = strtoupper(trim($value));

        $exists = Course::whereRaw('UPPER(TRIM(courses_code)) = ?', [$normalized])->exists();

        if ($exists) {
            $this->addError('newCourseCode', 'A course with this code already exists. Pick it from the existing courses list instead.');
        } else {
            $this->resetErrorBag('newCourseCode');
        }
    }

    public function updatedNewCourseName($value)
    {
        $normalized = strtoupper(trim($value));

        $exists = Course::whereRaw('UPPER(TRIM(courses_name)) = ?', [$normalized])->exists();

        if ($exists) {
            $this->addError('newCourseName', 'A course with this name already exists. Pick it from the existing courses list instead.');
        } else {
            $this->resetErrorBag('newCourseName');
        }
    }

    public function render()
    {
        return view('livewire.lecturer.add-student-to-subject');
    }
}
