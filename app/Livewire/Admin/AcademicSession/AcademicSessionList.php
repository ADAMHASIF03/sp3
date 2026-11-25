<?php

namespace App\Livewire\Admin\AcademicSession;

use App\Models\AcademicSession;
use App\Models\ProgrammeType;
use App\Support\DepartmentTagging;
use Flux\Flux;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Academic sessions.
 *
 * A small list (a few sessions per year), so it is a Flux table on this page
 * rather than PowerGrid. Each row has an Actions menu that calls the methods
 * below; activating, closing evaluation and releasing results ask for
 * confirmation in a Flux modal first. toggleStatus() and toggleEvaluation()
 * are unchanged in what they do, and keep their own tests
 * (AdminDepartmentManagementTest).
 *
 * Results release: lecturers see their scores for a session only once an
 * admin releases them (normally after week 14). Hiding them again is one
 * click. Tested in ResultsReleaseTest.
 *
 * Security (CLAUDE.md): every public method is an HTTP endpoint and every
 * public property is client-writable. Each method checks the user is an
 * admin; the session a modal is about ($selectedId) is #[Locked], so only the
 * server can choose it; the dates are validated before saving; the two
 * filters are checked against what their dropdowns offer, anything else is
 * ignored.
 */
#[Title('Admin | Academic Session')]
class AcademicSessionList extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    /** Status filter: URL value => academic_sessions.status. */
    private const STATUSES = ['active' => 'Y', 'inactive' => 'N'];

    /** Programme type filter (an id from the dropdown). Client-writable: see typeId(). */
    #[Url(as: 'type', except: '')]
    public string $typeFilter = '';

    /** Status filter: 'active' | 'inactive'. Client-writable: see STATUSES. */
    #[Url(as: 'status', except: '')]
    public string $statusFilter = '';

    /** The session the open modal is about. Set by the server only. */
    #[Locked]
    public ?int $selectedId = null;

    /** "Set dates" form, as Y-m-d (client-writable: validated in saveDates()). */
    public string $startDate = '';

    public string $endDate = '';

    /* ---------------------------------------------------------- row Actions menu */

    public function confirmActivate(int $id): void
    {
        $this->select($id);
        $this->modal('activate-session')->show();
    }

    public function confirmCloseEvaluation(int $id): void
    {
        $this->select($id);
        $this->modal('close-evaluation')->show();
    }

    /** Opening needs no confirmation (it was never asked before either). */
    public function openEvaluation(int $id): void
    {
        $this->authorizeAdmin();

        $session = AcademicSession::findOrFail($id);

        // Never flip an already-open window closed (e.g. a stale menu).
        if ($session->evaluation_open === 'Y') {
            Flux::toast(text: 'Evaluation is already open for this session.');

            return;
        }

        $this->toggleEvaluation($id);
    }

    public function confirmReleaseResults(int $id): void
    {
        $this->select($id);
        $this->modal('release-results')->show();
    }

    /**
     * Hide this session's scores from lecturers again. No confirmation: it
     * only takes scores away, and releasing them again is one click.
     */
    public function hideResults(int $id): void
    {
        $this->authorizeAdmin();

        $session = AcademicSession::findOrFail($id);

        if (! $session->resultsReleased()) {
            Flux::toast(text: 'Results for this session are already hidden from lecturers.');

            return;
        }

        $session->forceFill(['results_released_at' => null])->save();

        logger()->info('Evaluation results hidden from lecturers', [
            'academic_sessions_id' => $session->academic_sessions_id,
            'by_user_id'           => auth()->id(),
        ]);

        Flux::toast(text: 'Results hidden. Lecturers now see response counts only.', variant: 'success');
    }

    public function editDates(int $id): void
    {
        $session = $this->select($id);

        $this->startDate = $session->start_date ? Carbon::parse($session->start_date)->format('Y-m-d') : '';
        $this->endDate   = $session->end_date ? Carbon::parse($session->end_date)->format('Y-m-d') : '';
        $this->resetValidation();

        $this->modal('session-dates')->show();
    }

    /* ---------------------------------------------------------- modal buttons */

    public function activateSelected(): void
    {
        abort_unless($this->selectedId, 404);

        $this->toggleStatus($this->selectedId);
        $this->modal('activate-session')->close();
    }

    public function closeSelectedEvaluation(): void
    {
        abort_unless($this->selectedId, 404);
        $this->authorizeAdmin();

        // Only close what is open: never re-open by accident.
        if (AcademicSession::findOrFail($this->selectedId)->evaluation_open === 'Y') {
            $this->toggleEvaluation($this->selectedId);
        }

        $this->modal('close-evaluation')->close();
    }

    public function releaseSelectedResults(): void
    {
        abort_unless($this->selectedId, 404);
        $this->authorizeAdmin();

        $session = AcademicSession::findOrFail($this->selectedId);

        // Only release what is hidden: a stale modal never moves the date.
        if (! $session->resultsReleased()) {
            $session->forceFill(['results_released_at' => now()])->save();

            logger()->info('Evaluation results released to lecturers', [
                'academic_sessions_id' => $session->academic_sessions_id,
                'evaluation_open'      => $session->evaluation_open,
                'by_user_id'           => auth()->id(),
            ]);

            Flux::toast(text: 'Results released. Lecturers can now see their scores for this session.', variant: 'success');
        }

        $this->modal('release-results')->close();
    }

    public function saveDates(): void
    {
        $this->authorizeAdmin();
        abort_unless($this->selectedId, 404);

        $session = AcademicSession::findOrFail($this->selectedId);

        $this->validate(
            [
                'startDate' => ['required', 'date_format:Y-m-d'],
                'endDate'   => ['required', 'date_format:Y-m-d', 'after_or_equal:startDate'],
            ],
            [
                'endDate.after_or_equal' => 'The end date must be on or after the start date.',
            ],
            ['startDate' => 'start date', 'endDate' => 'end date'],
        );

        // Only the two dates. Status and evaluation are never touched here.
        $session->update(['start_date' => $this->startDate, 'end_date' => $this->endDate]);

        logger()->info('Academic session dates set', [
            'academic_sessions_id' => $session->academic_sessions_id,
            'start_date'           => $this->startDate,
            'end_date'             => $this->endDate,
            'by_user_id'           => auth()->id(),
        ]);

        Flux::toast(text: 'Dates saved.', variant: 'success');
        $this->modal('session-dates')->close();
    }

    /* ---------------------------------------------------------- the changes */

    public function toggleStatus($sessionId)
    {
        $this->authorizeAdmin();

        $session = AcademicSession::with('programmeType')->findOrFail($sessionId);

        if ($session->status === 'Y') {
            Flux::toast(text: 'This session is already active.');
            return;
        }

        if (is_null($session->programme_type_id)) {
            Flux::toast(text: 'Cannot activate: this session has no programme type set.', variant: 'danger');
            return;
        }

        $snapshotted = 0;

        try {
            DB::transaction(function () use ($session, &$snapshotted) {
                $closingIds = AcademicSession::where('status', 'Y')
                    ->where('programme_type_id', $session->programme_type_id)
                    ->where('academic_sessions_id', '!=', $session->academic_sessions_id)
                    ->lockForUpdate()
                    ->pluck('academic_sessions_id');

                // Save each lecturer's department onto the sessions being replaced,
                // BEFORE they close — from here on HOD reports for those sessions
                // no longer move when a lecturer changes department.
                $snapshotted = DepartmentTagging::snapshotSessions($closingIds);

                // Deactivate the current active session for the SAME programme type,
                // and close its evaluation window so no stale 'Y' is left behind.
                AcademicSession::whereIn('academic_sessions_id', $closingIds)
                    ->update(['status' => 'N', 'evaluation_open' => 'N']);

                $session->update(['status' => 'Y']);
            });

            logger()->info('Departments saved for replaced session(s)', [
                'activated_session_id' => $session->academic_sessions_id,
                'rows_saved'           => $snapshotted,
                'by_user_id'           => auth()->id(),
            ]);

            Flux::toast(
                heading: 'Academic session activated.',
                text: ($session->programmeType->name ?? 'Unknown') . ': ' . $session->academic_year . ' — Semester ' . $session->term,
                variant: 'success',
            );
        } catch (\Throwable $e) {
            Flux::toast(text: 'Failed to activate the session. The error has been logged.', variant: 'danger');
            logger()->error('AcademicSession activation error', [
                'academic_sessions_id' => $sessionId,
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);
        }

    }

    public function toggleEvaluation($sessionId)
    {
        $this->authorizeAdmin();

        $session = AcademicSession::with('programmeType')->findOrFail($sessionId);

        if ($session->status !== 'Y') {
            Flux::toast(text: 'Only the current session can have its evaluation window changed.', variant: 'danger');
            return;
        }

        try {
            $opening = $session->evaluation_open !== 'Y';

            $session->update(['evaluation_open' => $opening ? 'Y' : 'N']);

            $typeName = $session->programmeType->name ?? 'this programme type';

            if ($opening) {
                Flux::toast(text: 'Evaluation opened for ' . $typeName . '.', variant: 'success');
            } else {
                $untagged = DepartmentTagging::untaggedTeachingCount([$session->academic_sessions_id]);

                Flux::toast(
                    heading: 'Evaluation closed for ' . $typeName . '.',
                    text: 'Students can no longer submit. Existing submissions and reports are unaffected.'
                        . ($untagged > 0 ? " {$untagged} lecturer(s) teaching this session still have no department: tag them before activating the next session." : ''),
                    variant: $untagged > 0 ? 'warning' : 'success',
                );
            }

            logger()->info('Evaluation window changed', [
                'academic_sessions_id' => $session->academic_sessions_id,
                'programme_type_id'    => $session->programme_type_id,
                'evaluation_open'      => $opening ? 'Y' : 'N',
                'by_user_id'           => auth()->id(),
            ]);
        } catch (\Throwable $e) {
            Flux::toast(text: 'Failed to update the evaluation window. The error has been logged.', variant: 'danger');
            logger()->error('Evaluation window error', [
                'academic_sessions_id' => $sessionId,
                'error' => $e->getMessage(),
                'line'  => $e->getLine(),
                'file'  => $e->getFile(),
            ]);
        }

    }

    /* ---------------------------------------------------------- view */

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('typeFilter', 'statusFilter');
        $this->resetPage();
    }

    /** @return Collection<int, ProgrammeType> */
    #[Computed]
    public function programmeTypes(): Collection
    {
        return ProgrammeType::orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function selected(): ?AcademicSession
    {
        return $this->selectedId
            ? AcademicSession::with('programmeType')->find($this->selectedId)
            : null;
    }

    public function render()
    {
        $selected = $this->selected;

        // Untagged-lecturer warnings, only for the session a modal is about:
        //  - activating closes the active session of the same programme type,
        //    and saves departments at that moment;
        //  - closing evaluation: lecturers of this session with no department.
        $untaggedClosing = 0;
        $untaggedHere    = 0;

        if ($selected) {
            $replacedIds = AcademicSession::where('status', 'Y')
                ->where('programme_type_id', $selected->programme_type_id)
                ->where('academic_sessions_id', '!=', $selected->academic_sessions_id)
                ->pluck('academic_sessions_id');

            $untaggedClosing = $replacedIds->isEmpty() ? 0 : DepartmentTagging::untaggedTeachingCount($replacedIds->all());
            $untaggedHere    = DepartmentTagging::untaggedTeachingCount([$selected->academic_sessions_id]);
        }

        $isAdmin = (bool) auth()->user()?->isAdmin();

        return view('livewire.admin.academic-session.academic-session-list', [
            'sessions'        => $isAdmin ? $this->sessions() : $this->emptyPage(),
            'programmeTypes'  => $isAdmin ? $this->programmeTypes : collect(),
            'filtering'       => $this->typeId() !== null || $this->statusValue() !== null,
            'selected'        => $selected,
            'untaggedClosing' => $untaggedClosing,
            'untaggedHere'    => $untaggedHere,
        ]);
    }

    /* ---------------------------------------------------------- helpers */

    private function select(int $id): AcademicSession
    {
        $this->authorizeAdmin();

        $session = AcademicSession::findOrFail($id);

        $this->selectedId = $session->academic_sessions_id;
        unset($this->selected);

        return $session;
    }

    /**
     * Newest year first, then term, then programme type. Programme type is
     * eager loaded: a page costs the same few queries however many rows.
     */
    private function sessions(): LengthAwarePaginator
    {
        $typeId = $this->typeId();
        $status = $this->statusValue();

        return AcademicSession::with('programmeType:id,name')
            ->when($typeId !== null, fn ($q) => $q->where('programme_type_id', $typeId))
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->orderByDesc('academic_year')
            ->orderByDesc('term')
            ->orderBy('programme_type_id')
            ->paginate(self::PER_PAGE);
    }

    /** The route is admin-only; a non-admin reaching the component sees no rows. */
    private function emptyPage(): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 0, self::PER_PAGE);
    }

    /** The type filter as an id the dropdown offers, or null (= all types). */
    private function typeId(): ?int
    {
        $id = filter_var($this->typeFilter, FILTER_VALIDATE_INT);

        if ($id === false || ! auth()->user()?->isAdmin()) {
            return null;
        }

        return $this->programmeTypes->contains('id', $id) ? $id : null;
    }

    /** The status filter as a column value ('Y' / 'N'), or null (= all). */
    private function statusValue(): ?string
    {
        return self::STATUSES[$this->statusFilter] ?? null;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }
}
