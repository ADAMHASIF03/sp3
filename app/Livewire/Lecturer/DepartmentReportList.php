<?php

namespace App\Livewire\Lecturer;

use App\Livewire\Concerns\QueuesReportExports;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Support\DepartmentReportQuery;
use App\Support\ReportListPdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;
use Flux\Flux;

/**
 * Department report page for the appointed Head of Department (KJ).
 *
 * Access comes ONLY from departments.head_lecturer_id, which only admin sets.
 * The department is re-derived from the logged-in user on every request —
 * never stored in a client-writable property.
 *
 * This page owns the session selector, the department average cards and the
 * PDF export. The list itself is DepartmentReportTable (PowerGrid). Both read
 * rows from DepartmentReportQuery, so the table, the cards and the PDF always
 * agree on which lecturers belong to the department.
 */
#[Title('Department Reports')]
class DepartmentReportList extends Component
{
    use QueuesReportExports;

    /** Selected session id ('' = all). Client-writable — always read through sessionId(). */
    public $academicSessionFilter = '';

    public function mount()
    {
        $department = $this->department(); // 403s if the viewer is not an appointed HOD

        // Open on a real session, not "All sessions": the average card means
        // something and Export PDF works straight away. Active sessions come
        // first in departmentSessions(), so this is the active one if there is
        // one, otherwise the most recent session the department taught in.
        if (blank($this->academicSessionFilter)) {
            $this->academicSessionFilter = (string) ($this->departmentSessions($department)->first()?->academic_sessions_id ?? '');
        }
    }

    /** The department the logged-in lecturer heads. Aborts if none. */
    protected function department(): Department
    {
        $department = auth()->user()?->lecturer?->headedDepartment()->with('faculty')->first();

        abort_unless($department, 403, 'Anda bukan Ketua Jabatan yang dilantik. Sila hubungi pentadbir sistem.');

        return $department;
    }

    /**
     * Only sessions this department actually taught in (same inDepartment
     * rule as the list), active first, then newest. Memoised per request.
     *
     * @return Collection<int, AcademicSession>
     */
    protected function departmentSessions(Department $department): Collection
    {
        return once(fn () => AcademicSession::with('programmeType')
            ->whereIn('academic_sessions_id', DepartmentReportQuery::scope($department)
                ->select('teaching_assignments.academic_sessions_id'))
            ->orderByRaw("CASE WHEN status = 'Y' THEN 0 ELSE 1 END")
            ->orderByDesc('academic_year')
            ->orderByDesc('term')
            ->get());
    }

    /** The selected session as a positive int, or null for "all sessions". */
    protected function sessionId(): ?int
    {
        $id = filter_var($this->academicSessionFilter, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    /** Same calculation the lecturer dashboard's benchmark card uses. */
    protected function summaryFrom($rows): array
    {
        return DepartmentReportQuery::summary($rows);
    }

    /** Department summary list for the KJ's own department. Queued, landscape. */
    public function exportListToPdf(): void
    {
        $department = $this->department();
        $sessionId  = $this->sessionId();

        if ($sessionId === null) {
            Flux::toast(variant: 'danger', text: 'Please select an academic session before exporting.');
            return;
        }

        $rows = DepartmentReportQuery::rows($department, $sessionId)
            ->orderBy('users.name')
            ->get();

        if ($rows->isEmpty()) {
            Flux::toast(variant: 'danger', text: 'No records to export for the selected filters.');
            return;
        }

        $session = DB::table('academic_sessions')
            ->where('academic_sessions_id', $sessionId)
            ->first();

        $filename = 'LaporanJabatan_'
            . str($department->code ?? 'jabatan')->slug('_') . '_'
            . str($session->session_code ?? '')->slug('_') . '_'
            . now()->format('d-m-Y') . '.pdf';

        $this->queueReportExport('pdf.faculty-report-list', [
            'rows'        => ReportListPdf::rows($rows),
            'summary'     => $this->summaryFrom($rows),
            'faculty'     => ReportListPdf::faculty($department->faculty),
            'department'  => ReportListPdf::department($department),
            'session'     => ReportListPdf::session($session),
            'generatedAt' => now(),
        ], $filename, landscape: true);
    }

    public function render()
    {
        $department = $this->department();
        $sessionId  = $this->sessionId();

        return view('livewire.lecturer.department-report-list', [
            'department'       => $department,
            'sessionId'        => $sessionId,
            'academicSessions' => $this->departmentSessions($department),
            'summary'          => $this->summaryFrom(DepartmentReportQuery::rows($department, $sessionId)->get()),
        ]);
    }
}
