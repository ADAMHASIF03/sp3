<?php

namespace App\Livewire\Student;

use App\Models\AcademicSession;
use App\Models\Course;
use App\Models\Student;
use App\Support\LecturerSelection;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student → Courses to evaluate → Choose lecturers (one course).
 *
 * Lecturers are picked with checkboxes: each Flux checkbox group is bound to
 * $poolTicked / $foundTicked, and a change there calls add() or remove().
 * After every add / remove the server rewrites both lists from what is saved,
 * so the boxes always match "Your lecturers" — including after the Remove
 * button (UAT, 1 Dec 2026: before, Remove left the box ticked). Picked
 * lecturers stay in the lists, ticked, so a student can tick several in a row.
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint. The course
 * and session are #[Locked] and re-checked against the student's own
 * enrolment on every action (LecturerSelection does it again inside its
 * lock). The client-writable inputs are $search, $facultyId and the two
 * ticked lists: $search is bounded and escaped as a LIKE pattern; $facultyId
 * is only used if it is a faculty offered by faculties() (see
 * facultyFilter()); a ticked list only counts for lecturers its own group
 * shows (see applyTicks()). Lecturer ids passed to add() / remove() are
 * validated by LecturerSelection: only an active account with role Lecturer
 * can be added — never trusted.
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

    /** Faculty filter for the search: a faculty id as text, '' = all faculties. */
    public string $facultyId = '';

    /**
     * Bumped on every add/remove so the checkbox cards are rebuilt from the
     * server's answer — a refused tick (limit, closed) must not stay ticked.
     */
    #[Locked]
    public int $version = 0;

    /**
     * Ticked boxes in "Lecturers teaching this course" and in the search
     * results, as lecturer ids (text, as the browser sends them). Bound to each
     * checkbox group. Client-writable: only read to see which box changed;
     * rewritten by syncTicked() after every action.
     *
     * @var list<string>
     */
    public array $poolTicked = [];

    /** @var list<string> */
    public array $foundTicked = [];

    public function mount(int $course_id): void
    {
        $student = $this->student();
        $session = LecturerSelection::sessionFor($student);

        // Only a student-selection session, only the student's own course.
        abort_unless($session && LecturerSelection::isEnrolled($student, $course_id, (int) $session->academic_sessions_id), 403);

        $this->courseId  = $course_id;
        $this->sessionId = (int) $session->academic_sessions_id;

        $this->syncTicked();
    }

    /** A box in "Lecturers teaching this course" was ticked or unticked. */
    public function updatedPoolTicked(): void
    {
        $this->applyTicks($this->poolTicked, $this->pool->pluck('lecturer_id'));
    }

    /** A box in the search results was ticked or unticked. */
    public function updatedFoundTicked(): void
    {
        $this->applyTicks($this->foundTicked, $this->results->pluck('lecturer_id'));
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

    /** The course's suggestions, chosen ones included (shown ticked). */
    #[Computed]
    public function pool()
    {
        return LecturerSelection::pool($this->courseId, $this->sessionId);
    }

    #[Computed]
    public function faculties()
    {
        return LecturerSelection::faculties();
    }

    #[Computed]
    public function results()
    {
        // Pool lecturers are already listed above: don't list them twice.
        $poolIds = $this->pool->pluck('lecturer_id')->map(fn ($id) => (int) $id)->all();

        // Client-writable: bounded here, escaped as a LIKE pattern in search().
        return LecturerSelection::search(
            $this->session->session_code, mb_substr($this->search, 0, 60), $poolIds, $this->facultyFilter(),
        );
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
        $max       = LecturerSelection::max();
        $chosenIds = array_flip($this->chosenIds());

        return view('livewire.student.choose-lecturers', [
            'max'          => $max,
            'canChange'    => $this->session->isEvaluationOpen(),
            'full'         => $this->chosen->count() >= $max,
            'chosenIds'    => $chosenIds,
            // Every suggestion is ticked: say so, and point to the search, so the
            // student knows the list is used up rather than complete.
            'poolUsedUp'   => $this->pool->isNotEmpty()
                && $this->pool->every(fn ($l) => isset($chosenIds[(int) $l->lecturer_id])),
            'evaluatedIds' => $this->chosen->where('evaluated', true)->pluck('lecturer_id')->map(fn ($id) => (int) $id)->flip()->all(),
            'searching'    => mb_strlen(trim($this->search)) >= 3 || $this->facultyFilter() !== null,
            // The cap search() used, so the page can say the list was cut.
            'resultLimit'  => LecturerSelection::limitFor($this->facultyFilter()),
        ]);
    }

    /**
     * $facultyId as a faculty this student may filter by, or null for "all".
     * Anything else the browser sends (unknown id, text) is ignored.
     */
    private function facultyFilter(): ?int
    {
        if (! ctype_digit($this->facultyId)) {
            return null;
        }

        $id = (int) $this->facultyId;

        return $this->faculties->contains(fn ($f) => (int) $f->faculty_id === $id) ? $id : null;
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

        // Flux toast: no redirect follows here, so the toast event reaches the page.
        $result === LecturerSelection::OK
            ? Flux::toast(text: $success, variant: 'success')
            : Flux::toast(text: $messages[$result] ?? 'That did not work. Please try again.', variant: 'warning');

        // The search is kept, so the student can tick several from the same results.
        $this->version++;

        unset($this->chosen, $this->pool, $this->results);

        $this->syncTicked();
    }

    /**
     * Turn a group's ticked list into add() / remove() calls. Only lecturers
     * that group shows count: anything else in the list (a forged id, text) is
     * ignored. A list that changes nothing still resets the boxes.
     *
     * @param array<mixed>                    $ticked
     * @param \Illuminate\Support\Collection  $shownIds
     */
    private function applyTicks(array $ticked, $shownIds): void
    {
        $shown  = $shownIds->map(fn ($id) => (int) $id)->all();
        $wanted = array_map('intval', array_filter($ticked, fn ($v) => is_int($v) || (is_string($v) && ctype_digit($v))));
        $want   = array_values(array_intersect($shown, $wanted));
        $have   = array_values(array_intersect($shown, $this->chosenIds()));

        $toAdd    = array_diff($want, $have);
        $toRemove = array_diff($have, $want);

        foreach ($toAdd as $id) {
            $this->add($id);
        }

        foreach ($toRemove as $id) {
            $this->remove($id);
        }

        if ($toAdd === [] && $toRemove === []) {
            $this->syncTicked();
        }
    }

    /** Both ticked lists = what is saved, so every box shows the truth. */
    private function syncTicked(): void
    {
        $chosen = array_map('strval', $this->chosenIds());

        $this->poolTicked  = $chosen;
        $this->foundTicked = $chosen;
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
