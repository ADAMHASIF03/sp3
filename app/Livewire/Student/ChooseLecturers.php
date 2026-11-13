<?php

namespace App\Livewire\Student;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Student;
use App\Support\LecturerSelection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/**
 * Student → Courses to evaluate → Choose lecturers (one course).
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint. The course
 * and session are #[Locked] and re-checked against the student's own
 * enrolment on every action (LecturerSelection does it again inside its
 * lock). The only client-writable input is $search; lecturer ids passed to
 * add() / remove() are validated by LecturerSelection against the pool and
 * this session's teaching lecturers — never trusted.
 */
#[Title('Student | Choose lecturers')]
class ChooseLecturers extends Component
{
    #[Locked]
    public int $courseId;

    #[Locked]
    public int $sessionId;

    /** "My lecturer isn't listed" search. */
    public string $search = '';

    public function mount(int $course_id): void
    {
        $student = $this->student();
        $session = LecturerSelection::sessionFor($student);

        // Only a student-selection session, only the student's own course.
        abort_unless($session && LecturerSelection::isEnrolled($student, $course_id, (int) $session->academic_sessions_id), 403);

        $this->courseId  = $course_id;
        $this->sessionId = (int) $session->academic_sessions_id;
    }

    #[Computed]
    public function course(): ?Course
    {
        return Course::find($this->courseId);
    }

    #[Computed]
    public function session(): AcademicSession
    {
        $session = LecturerSelection::sessionFor($this->student());

        // The session changed under the page (closed, switched): stop here.
        abort_unless($session && (int) $session->academic_sessions_id === $this->sessionId, 403);

        return $session;
    }

    #[Computed]
    public function chosen()
    {
        return LecturerSelection::chosen($this->student(), $this->courseId, $this->sessionId);
    }

    #[Computed]
    public function pool()
    {
        return LecturerSelection::pool($this->courseId, $this->sessionId, $this->chosenIds());
    }

    #[Computed]
    public function results()
    {
        // Client-writable: bounded here, escaped as a LIKE pattern in search().
        return LecturerSelection::search($this->session->session_code, mb_substr($this->search, 0, 60), $this->chosenIds());
    }

    public function add(int $lecturerId): void
    {
        $this->apply(LecturerSelection::add(
            $this->student(), $this->session, $this->courseId, $lecturerId, (int) Auth::id(),
        ), 'Lecturer added.');
    }

    public function remove(int $lecturerId): void
    {
        $this->apply(LecturerSelection::remove(
            $this->student(), $this->session, $this->courseId, $lecturerId, (int) Auth::id(),
        ), 'Lecturer removed.');
    }

    public function render()
    {
        return view('livewire.student.choose-lecturers', [
            'max'        => LecturerSelection::max(),
            'canChange'  => $this->session->isEvaluationOpen(),
            // The pool is listed minus what is already chosen, so an empty list
            // after a pool pick means "all chosen", not "this course has none".
            'poolUsedUp' => $this->chosen->contains(fn ($l) => $l->source !== 'search'),
        ]);
    }

    private function apply(?string $result, string $success): void
    {
        $messages = [
            LecturerSelection::CLOSED       => 'Choosing lecturers is closed for this semester.',
            LecturerSelection::NOT_ENROLLED => 'You are not enrolled in this course.',
            LecturerSelection::ALREADY      => 'You have already chosen this lecturer.',
            LecturerSelection::LIMIT        => 'You can choose at most ' . LecturerSelection::max() . ' lecturers for one course.',
            LecturerSelection::NOT_ALLOWED  => 'That lecturer cannot be chosen for this course.',
            LecturerSelection::NOT_CHOSEN   => 'That lecturer is not on your list.',
            LecturerSelection::EVALUATED    => 'You have already evaluated this lecturer, so they stay on your list.',
        ];

        $result === LecturerSelection::OK
            ? Toaster::success($success)
            : Toaster::warning($messages[$result] ?? 'That did not work. Please try again.');

        if ($result === LecturerSelection::OK) {
            $this->search = '';
        }

        unset($this->chosen, $this->pool, $this->results);
    }

    /** @return list<int> */
    private function chosenIds(): array
    {
        return $this->chosen->pluck('lecturer_id')->map(fn ($id) => (int) $id)->all();
    }

    private function student(): Student
    {
        $student = Student::with('programme')->where('users_id', Auth::id())->first();

        abort_unless($student, 403);

        return $student;
    }
}
