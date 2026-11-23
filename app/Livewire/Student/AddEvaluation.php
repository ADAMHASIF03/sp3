<?php

namespace App\Livewire\Student;

use App\Models\Evaluate;
use App\Models\Lecturer;
use App\Models\Question;
use App\Models\Questionnaire_Question;
use App\Models\Questionnaires;
use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\Subject_Enrollment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Flux\Flux;
use App\Support\Toast;
use Livewire\Attributes\Title;
use App\Support\EvaluationScoring;
use Livewire\Attributes\Locked;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use App\Models\StudentLecturerAssignment;


#[Title('Student | Evaluate')]


class AddEvaluation extends Component
{
    // Props coming from the route
    #[Locked] public $course_id;
    #[Locked] public $academic_sessions_id;
    #[Locked] public $lecturer_id;

    // Prepared data for the view
    public $sections = [];
    public $scores = [];

    // Header info
    public $coursescode, $coursesname, $lecturername;
    public $currentAcademicSession;

    public function mount($course_id, $academic_sessions_id, $lecturer_id)
    {
        $this->course_id  = (int) $course_id;
        $this->academic_sessions_id = (int) $academic_sessions_id;
        $this->lecturer_id = (int) $lecturer_id; // 👈 set directly from route

        // 🔒 SECURITY CHECK 1: Verify active semester exists
        // Get student first so we can check their programme type
        $student = Student::where('users_id', Auth::user()->id)->first();

        if (!$student) {
            Toast::next('Student profile not found. Please contact administrator.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        $programmeType   = $student->programme->programme_type_id ?? null;
        $currentAcademicSession = AcademicSession::where('status', 'Y')
            ->where('programme_type_id', $programmeType)
            ->first();
        $this->currentAcademicSession = $currentAcademicSession;

        if (!$currentAcademicSession) {
            Toast::next('No active semester found. Please contact administrator.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        if ($currentAcademicSession->academic_sessions_id !== $this->academic_sessions_id) {
            Toast::next('Evaluation is only allowed for the current active semester.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        if ((int) $currentAcademicSession->academic_sessions_id !== (int) $this->academic_sessions_id) {
            Toast::next('Evaluation is only allowed for the current active semester.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 Evaluation window must be open
        if (! $currentAcademicSession->isEvaluationOpen()) {
            Toast::next('The evaluation period for this semester has not opened yet.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 2: Verify student is enrolled in this courses
        $enrollment = Subject_Enrollment::where('student_id', $student->student_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->first();

        if (!$enrollment) {
            Toast::next('You are not enrolled in this courses for the current semester.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 4: Verify this lecturer is actually assigned to this courses
        $pairing = StudentLecturerAssignment::where('student_id', $student->student_id)
        ->where('course_id', $this->course_id)
        ->where('lecturer_id', $this->lecturer_id)
        ->where('academic_sessions_id', $this->academic_sessions_id)
        ->first();

        if (! $pairing) {
            Toast::next('This lecturer does not teach you in this course.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 5: Check if already evaluated THIS specific lecturer
        $existingEvaluation = Evaluate::where('student_id', $student->student_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->where('lecturer_id', $this->lecturer_id) // 👈 per lecturer check
            ->exists();

        if ($existingEvaluation) {
            Toast::next('You have already evaluated this lecturer for this courses.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // Set header info from the verified teaching assignment
        $this->coursesname  = $pairing->course->course_name ?? 'Unknown Course';
        $this->coursescode  = $pairing->course->course_code ?? 'N/A';
        $this->lecturername = $pairing->lecturer->user->name ?? 'Unknown Lecturer';

        // Load questions
        $this->loadQuestions();
    }

    /**
     * Load questions method
     */
    private function loadQuestions()
    {
        // 1) Get or create the questionnaire for this courses+semester
        $questionnaire = Questionnaires::firstOrCreate(
            ['course_id' => $this->course_id, 'academic_sessions_id' => $this->academic_sessions_id]
        );

        // 2) If it was just created OR has no items yet, seed from default questions
        if ($questionnaire->wasRecentlyCreated || $questionnaire->questions()->count() === 0) {
            $defaults = Question::orderBy('order_no')->get();

            foreach ($defaults as $i => $q) {
                Questionnaire_Question::create([
                    'questionnaires_id' => $questionnaire->questionnaires_id,
                    'question_id'       => $q->question_id,
                    'order_no'          => $q->order_no ?? ($i + 1),
                ]);
            }
        }

        // 3) Load items with question text
        $questions = Questionnaire_Question::with('question')
            ->where('questionnaires_id', $questionnaire->questionnaires_id)
            ->orderBy('order_no')
            ->get()
            ->map(function ($qq) {
                return [
                    'id'    => $qq->question_id,
                    'text'  => $qq->question->question_text,
                    'order' => $qq->order_no ?? 0,
                ];
            })
            ->values();

        $this->sections = [];

        // 4) Group by the shared section definition
        foreach (EvaluationScoring::SECTIONS as $label => $range) {
            $items = $questions
                ->filter(fn ($q) => $q['order'] >= $range['start'] && $q['order'] <= $range['end'])
                ->values()
                ->all();

            if ($items) {
                $this->sections[$label] = $items;
            }
        }

        // Scores are keyed only from questions that landed in a section,
        // so the completion check can never wait on a question that isn't shown.
        foreach ($this->sections as $items) {
            foreach ($items as $q) {
                $this->scores[$q['id']] ??= null;
            }
        }
    }

    public function render()
    {
        return view('livewire.student.addevaluation');
    }

    /** Enrolled in this course/session AND paired with this lecturer for it. */
    private function studentMayEvaluate(int $studentId): bool
    {
        return Subject_Enrollment::where('student_id', $studentId)
                ->where('course_id', $this->course_id)
                ->where('academic_sessions_id', $this->academic_sessions_id)
                ->exists()
            && StudentLecturerAssignment::where('student_id', $studentId)
                ->where('course_id', $this->course_id)
                ->where('lecturer_id', $this->lecturer_id)
                ->where('academic_sessions_id', $this->academic_sessions_id)
                ->exists();
    }

    public function resetForm()
    {
        foreach ($this->scores as $key => $value) {
            $this->scores[$key] = null;
        }
    }

    private function expectedQuestionIds(): array
    {
        $questionnaire = Questionnaires::where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->first();

        abort_if(! $questionnaire, 403, 'No questionnaire exists for this course and session.');

        $ids = Questionnaire_Question::where('questionnaires_id', $questionnaire->questionnaires_id)
            ->orderBy('order_no')
            ->get(['question_id', 'order_no'])
            // Same section filter loadQuestions() applies, so the expected set
            // matches exactly what the student was shown.
            ->filter(fn ($item) => EvaluationScoring::sectionFor((int) ($item->order_no ?? 0)) !== null)
            ->pluck('question_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        abort_if(empty($ids), 403, 'This questionnaire has no questions configured.');

        return $ids;
    }

    public function updatedScores($value, $key)
    {
        if ($value !== null && ($value < 1 || $value > 5)) {
            $this->scores[$key] = null;
            session()->flash('error', 'Invalid rating selected. Please choose a rating between 1 and 5.');
        }
    }

    public function getCompletionPercentage()
    {
        $completed = collect($this->scores)->filter()->count();
        $total     = collect($this->scores)->count();

        return $total > 0 ? round(($completed / $total) * 100) : 0;
    }

    public function isComplete()
    {
        return collect($this->scores)->filter()->count() === collect($this->scores)->count() &&
            collect($this->scores)->count() > 0;
    }

    public function submitEvaluation()
    {
        if (!$this->lecturer_id) {
            session()->flash('error', 'Cannot submit evaluation: No lecturer assigned to this courses.');
            return;
        }

        $user = Auth::user();

        if (!$user) {
            Toast::next('Session expired. Please login again.', 'danger');
            return redirect()->route('login');
        }

        $student = $user->student;

        if (!$student) {
            session()->flash('error', 'Your student profile is not set up yet. Please contact the administrator.');
            return;
        }

        if (empty($student->matric_number)) {
            session()->flash('error', 'Your student profile is incomplete. Please contact the administrator.');
            return;
        }

        $session = AcademicSession::find($this->academic_sessions_id);

        if (! $session?->isEvaluationOpen()) {
            Toast::next('The evaluation period for this semester has closed.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 Re-check enrollment and pairing at submit time, for THIS user.
        // mount() checked them, but the ids live in the component snapshot, not
        // in the user's session — and the pairing can be removed by a re-import
        // while the form is open. Same rule as mount(): no pairing, no save.
        if (! $this->studentMayEvaluate($student->student_id)) {
            Toast::next('This lecturer does not teach you in this course.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

       $expected = $this->expectedQuestionIds();

        $submitted = [];
        foreach ($this->scores as $questionId => $score) {
            $submitted[(int) $questionId] = $score;
        }

        $submittedIds = array_keys($submitted);
        sort($submittedIds);
        sort($expected);

        if ($submittedIds !== $expected) {
            Toast::next('Your evaluation form is out of date. Please reload the page and try again.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 Now validate the values, with the key set already proven correct.
        $unanswered = 0;

        foreach ($expected as $questionId) {
            $score = $submitted[$questionId];

            if ($score === null || $score === '') {
                $unanswered++;
                continue;
            }

            if (! is_numeric($score) || (int) $score < 1 || (int) $score > EvaluationScoring::MAX_PER_ANSWER) {
                Flux::toast(variant: 'danger', text: 'Invalid rating submitted. Please choose a rating between 1 and 5.');
                return;
            }
        }

        if ($unanswered > 0) {
            session()->flash('error', "You must answer all questions. You have {$unanswered} unanswered questions remaining.");
            Flux::toast(variant: 'danger', text: "Please complete all " . count($expected) . " questions before submitting.");
            return;
        }

        $this->validate([
            'scores.*' => 'required|integer|min:1|max:5',
        ]);

        // 🔒 Final duplicate check per lecturer before inserting
        $existingEvaluation = Evaluate::where('student_id', $student->student_id)
            ->where('course_id', $this->course_id)
            ->where('academic_sessions_id', $this->academic_sessions_id)
            ->where('lecturer_id', $this->lecturer_id)
            ->exists();

        if ($existingEvaluation) {
            Toast::next('You have already evaluated this lecturer for this courses.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // Insert evaluations. The unique index on evaluation catches the
        // double-submit race (two tabs submitting at once) that the exists()
        // check above can't — answer it like the duplicate it is, not a 500.
        try {
            DB::transaction(function () use ($student, $expected, $submitted) {
                $rows = [];

                foreach ($expected as $questionId) {
                    $rows[] = [
                        'student_id'           => $student->student_id,
                        'question_id'          => $questionId,              // from the DB, never the client
                        'course_id'            => $this->course_id,
                        'lecturer_id'          => $this->lecturer_id,
                        'academic_sessions_id' => $this->academic_sessions_id,
                        'score'                => (int) $submitted[$questionId],
                        'evaluated_at'         => now(),
                    ];
                }

                Evaluate::insert($rows);
            });
        } catch (UniqueConstraintViolationException) {
            Toast::next('You have already evaluated this lecturer for this courses.', 'danger');
            return redirect()->route('student.evaluatelist');
        }

        // Toast::next(): the toast has to survive the redirect to the list.
        Toast::next("Evaluation submitted successfully! Thank you, {$user->name}.", 'success');
        return redirect()->route('student.evaluatelist');
    }
}
