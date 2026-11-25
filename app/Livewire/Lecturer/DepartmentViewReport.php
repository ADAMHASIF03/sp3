<?php

namespace App\Livewire\Lecturer;

use App\Models\Teaching_Assigment;
use Livewire\Attributes\Title;

/**
 * One evaluation report, opened by the appointed Head of Department (KJ).
 *
 * Everything except the access check is inherited from FacultyViewReport
 * (data loading, charts, PDF export). exportToPdf() re-runs ensureAuthorized(),
 * so the override below also protects the export.
 */
#[Title('Lecturer | Department Report')]
class DepartmentViewReport extends FacultyViewReport
{
    protected function ensureAuthorized(): void
    {
        // GATE 1: must be an appointed HOD (departments.head_lecturer_id — set by admin only).
        $department = auth()->user()?->lecturer?->headedDepartment;

        abort_unless(
            $department,
            403,
            'Anda bukan Ketua Jabatan yang dilantik. Sila hubungi pentadbir sistem.'
        );

        // GATE 2: the report must exist AND belong to that department for its session.
        // Uses the same scope as DepartmentReportList, so a HOD can never open a
        // report their own list would not show them.
        // Results must also be released (resultsReleased(), as in the list).
        $inDepartment = Teaching_Assigment::query()
            ->inDepartment($department->department_id)
            ->resultsReleased()
            ->where('teaching_assignments.lecturer_id', $this->lecturer_id)
            ->where('teaching_assignments.course_id', $this->course_id)
            ->where('teaching_assignments.academic_sessions_id', $this->academic_sessions_id)
            ->exists();

        abort_unless($inDepartment, 403, 'Pensyarah ini bukan di bawah jabatan anda bagi sesi tersebut.');
    }

    protected function buildReportData(): array
    {
        $department = auth()->user()->lecturer->headedDepartment()->with('faculty')->first();

        return array_merge(parent::buildReportData(), [
            'facultyName'    => $department?->faculty?->faculty_name,
            'departmentName' => $department?->name,
            'creditHours'    => $this->subjectInfo->credit_hours ?? null,
        ]);
    }

    public function render()
    {
        // Same screen as the faculty view — only the access rule differs.
        return view('livewire.lecturer.faculty-view-report');
    }
}
