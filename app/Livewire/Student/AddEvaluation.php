<?php

namespace App\Livewire\Student;

use App\Models\Evaluate;
use App\Models\Lecturer;
use App\Models\Question;
use App\Models\Questionnaire_Question;
use App\Models\Questionnaires;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Subject_Enrollment;
use App\Models\Teaching_Assigment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Masmerise\Toaster\Toaster;
use Livewire\Attributes\Title;
#[Title('Student | Evaluate')]

class AddEvaluation extends Component
{
    // Props coming from the route
    public $subject_id, $semester_id, $lecturer_id;

    // Prepared data for the view
    public $sections = [];
    public $scores = [];

    // Header info
    public $subjectcode, $subjectname, $lecturername;
    public $currentSemester;

    public function mount($subject_id, $semester_id, $lecturer_id)
    {
        $this->subject_id  = (int) $subject_id;
        $this->semester_id = (int) $semester_id;
        $this->lecturer_id = (int) $lecturer_id; // 👈 set directly from route

        // 🔒 SECURITY CHECK 1: Verify active semester exists
        // Get student first so we can check their programme type
        $student = Student::where('users_id', Auth::user()->id)->first();

        if (!$student) {
            session()->flash('error', 'Student profile not found. Please contact administrator.');
            return redirect()->route('student.evaluatelist');
        }

        $programmeType   = $student->course->programme_type_id ?? null;
        $currentSemester = Semester::where('status', 'Y')
            ->where('programme_type_id', $programmeType)
            ->first();
        $this->currentSemester = $currentSemester;

        if (!$currentSemester) {
            session()->flash('error', 'No active semester found. Please contact administrator.');
            return redirect()->route('student.evaluatelist');
        }

        if ($currentSemester->semester_id !== $this->semester_id) {
            session()->flash('error', 'Evaluation is only allowed for the current active semester.');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 2: Verify student is enrolled in this subject
        $enrollment = Subject_Enrollment::where('student_id', $student->student_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->first();

        if (!$enrollment) {
            session()->flash('error', 'You are not enrolled in this subject for the current semester.');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 4: Verify this lecturer is actually assigned to this subject
        $teachingAssignment = Teaching_Assigment::with(['subject', 'lecturer.user'])
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->where('lecturer_id', $this->lecturer_id) // 👈 now checks specific lecturer
            ->first();

        if (!$teachingAssignment) {
            session()->flash('error', 'This lecturer is not assigned to this subject.');
            return redirect()->route('student.evaluatelist');
        }

        // 🔒 SECURITY CHECK 5: Check if already evaluated THIS specific lecturer
        $existingEvaluation = Evaluate::where('student_id', $student->student_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->where('lecturer_id', $this->lecturer_id) // 👈 per lecturer check
            ->exists();

        if ($existingEvaluation) {
            session()->flash('error', 'You have already evaluated this lecturer for this subject.');
            return redirect()->route('student.evaluatelist');
        }

        // Set header info from the verified teaching assignment
        $this->subjectname  = $teachingAssignment->subject->subject_name ?? 'Unknown Subject';
        $this->subjectcode  = $teachingAssignment->subject->subject_code ?? 'N/A';
        $this->lecturername = $teachingAssignment->lecturer->user->name ?? 'Unknown Lecturer';

        // Load questions
        $this->loadQuestions();
    }

    /**
     * Load questions method
     */
    private function loadQuestions()
    {
        // 1) Get or create the questionnaire for this subject+semester
        $questionnaire = Questionnaires::firstOrCreate(
            ['subject_id' => $this->subject_id, 'semester_id' => $this->semester_id]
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

        // 4) Build three sections
        $this->sections = [
            'PENILAIAN KURSUS / COURSE EVALUATION'                   => [],
            'PENILAIAN PENGAJARAN / TEACHING EVALUATION'             => [],
            'PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS' => [],
        ];

        foreach ($questions as $index => $question) {
            $n = $index + 1;

            if ($n >= 1 && $n <= 2) {
                $this->sections['PENILAIAN KURSUS / COURSE EVALUATION'][] = $question;
            } elseif ($n >= 3 && $n <= 10) {
                $this->sections['PENILAIAN PENGAJARAN / TEACHING EVALUATION'][] = $question;
            } elseif ($n >= 11 && $n <= 12) {
                $this->sections['PENGGUNAAN BAHAN BANTU MENGAJAR / USE OF TEACHING AIDS'][] = $question;
            }

            $this->scores[$question['id']] = $this->scores[$question['id']] ?? null;
        }
    }

    public function render()
    {
        return view('livewire.student.addevaluation');
    }

    public function resetForm()
    {
        foreach ($this->scores as $key => $value) {
            $this->scores[$key] = null;
        }
    }

    public function updateProgress()
    {
        logger()->info('Evaluation progress updated', [
            'completed'  => collect($this->scores)->filter()->count(),
            'total'      => collect($this->scores)->count(),
            'percentage' => collect($this->scores)->count() > 0
                ? round((collect($this->scores)->filter()->count() / collect($this->scores)->count()) * 100)
                : 0
        ]);
    }

    public function updatedScores($value, $key)
    {
        if ($value !== null && ($value < 1 || $value > 5)) {
            $this->scores[$key] = null;
            session()->flash('error', 'Invalid rating selected. Please choose a rating between 1 and 5.');
        }

        logger()->debug('Score updated', [
            'question_id'      => $key,
            'score'            => $value,
            'student_progress' => collect($this->scores)->filter()->count() . '/' . collect($this->scores)->count()
        ]);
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

    private function validateAllQuestionsAnswered()
    {
        $totalQuestions    = collect($this->scores)->count();
        $answeredQuestions = collect($this->scores)->filter(function ($score) {
            return $score !== null && $score !== '';
        })->count();

        logger()->info('Question validation check:', [
            'total_questions'      => $totalQuestions,
            'answered_questions'   => $answeredQuestions,
            'completion_percentage' => $totalQuestions > 0
                ? round(($answeredQuestions / $totalQuestions) * 100)
                : 0
        ]);

        return $answeredQuestions === $totalQuestions && $totalQuestions > 0;
    }

    public function submitEvaluation()
    {
        if (!$this->lecturer_id) {
            session()->flash('error', 'Cannot submit evaluation: No lecturer assigned to this subject.');
            return;
        }

        $user = Auth::user();

        if (!$user) {
            session()->flash('error', 'Session expired. Please login again.');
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

        if (!$this->validateAllQuestionsAnswered()) {
            $totalQuestions    = collect($this->scores)->count();
            $answeredQuestions = collect($this->scores)->filter()->count();
            $remainingQuestions = $totalQuestions - $answeredQuestions;

            session()->flash('error', "You must answer all questions. You have {$remainingQuestions} unanswered questions remaining.");
            Toaster::error("Please complete all {$totalQuestions} questions before submitting.");
            return;
        }

        $this->validate([
            'scores.*' => 'required|integer|min:1|max:5',
        ]);

        // 🔒 Final duplicate check per lecturer before inserting
        $existingEvaluation = Evaluate::where('student_id', $student->student_id)
            ->where('subject_id', $this->subject_id)
            ->where('semester_id', $this->semester_id)
            ->where('lecturer_id', $this->lecturer_id)
            ->exists();

        if ($existingEvaluation) {
            session()->flash('error', 'You have already evaluated this lecturer for this subject.');
            return redirect()->route('student.evaluatelist');
        }

        // Insert evaluations
        foreach ($this->scores as $question_id => $score) {
            Evaluate::create([
                'student_id'   => $student->student_id,
                'question_id'  => $question_id,
                'subject_id'   => $this->subject_id,
                'lecturer_id'  => $this->lecturer_id,
                'semester_id'  => $this->semester_id,
                'score'        => $score,
                'evaluated_at' => now(),
            ]);
        }

        session()->flash('success', "Evaluation submitted successfully! Thank you, {$user->name}.");
        Toaster::success('Evaluation submitted successfully!');
        return redirect()->route('student.evaluatelist');
    }
}
