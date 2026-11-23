<?php

namespace App\Livewire\Admin\Department;

use Livewire\Component;
use App\Models\Department;
use App\Models\Lecturer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Flux\Flux;

/**
 * Department page: header counts + the HOD appoint modal.
 *
 * The list itself is DepartmentTable (PowerGrid). Its "Appoint HOD" button
 * dispatches `department-appoint` with the department id, handled by
 * openAppoint() below — which re-checks admin and re-loads the department, so
 * the id from the browser is never trusted on its own. After a change, the
 * table is told to refresh.
 */
#[Title('Admin | Department')]
class DepartmentList extends Component
{
    /** Name of the PowerGrid refresh event for DepartmentTable. */
    private const TABLE_REFRESH = 'pg:eventRefresh-department-table';

    /** Department whose HOD is being edited (modal open when set). Re-validated on save. */
    public $appointingDepartmentId = null;

    /** Selected lecturer in the appoint modal. Client-writable — validated on save. */
    public $headLecturerId = '';

    /* ---------- HOD appointment (admin only) ---------- */

    #[On('department-appoint')]
    public function openAppoint($departmentId)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $department = Department::findOrFail((int) $departmentId);

        $this->resetValidation();
        $this->appointingDepartmentId = $department->department_id;
        $this->headLecturerId         = $department->head_lecturer_id ?? '';

        $this->modal('appoint-hod')->show();
    }

    public function closeAppoint()
    {
        $this->reset(['appointingDepartmentId', 'headLecturerId']);
        $this->resetValidation();

        // Also called by the modal's wire:close; closing a closed modal is a no-op.
        $this->modal('appoint-hod')->close();
    }

    public function saveHead()
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $department = Department::with('faculty')->findOrFail((int) $this->appointingDepartmentId);

        $this->validate([
            'headLecturerId' => [
                'required',
                'integer',
                // HOD must be a lecturer in the same faculty as the department.
                Rule::exists('lecturers', 'lecturer_id')->where('faculty_id', $department->faculty_id),
            ],
        ], [
            'headLecturerId.required' => 'Please choose a lecturer.',
            'headLecturerId.exists'   => 'The lecturer must belong to ' . ($department->faculty->faculty_name ?? 'this faculty') . '.',
        ]);

        $lecturer = Lecturer::with('user')->findOrFail((int) $this->headLecturerId);

        $headsOther = Department::where('head_lecturer_id', $lecturer->lecturer_id)
            ->where('department_id', '!=', $department->department_id)
            ->first();

        if ($headsOther) {
            $this->addError('headLecturerId', "{$lecturer->user?->name} is already HOD of {$headsOther->name}. Remove that appointment first.");
            return;
        }

        DB::transaction(function () use ($department, $lecturer) {
            // The HOD must belong to the department they head.
            if ((int) $lecturer->department_id !== (int) $department->department_id) {
                $lecturer->department_id        = $department->department_id;
                $lecturer->department_tagged_by = 'admin';
                $lecturer->department_tagged_at = now();
                $lecturer->save();
            }

            // head_lecturer_id is not fillable — set explicitly.
            $department->head_lecturer_id = $lecturer->lecturer_id;
            $department->save();
        });

        logger()->info('HOD appointed', [
            'department_id' => $department->department_id,
            'lecturer_id'   => $lecturer->lecturer_id,
            'by_user_id'    => auth()->id(),
        ]);

        Flux::toast(variant: 'success', text: "{$lecturer->user?->name} appointed as HOD of {$department->name}.");

        $this->dispatch(self::TABLE_REFRESH);
        $this->closeAppoint();
    }

    public function removeHead($departmentId)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $department = Department::with('head.user')->findOrFail((int) $departmentId);

        if (! $department->head_lecturer_id) {
            Flux::toast(text: 'This department has no HOD.');
            return;
        }

        $name = $department->head?->user?->name ?? 'HOD';

        $department->head_lecturer_id = null;
        $department->save();

        logger()->info('HOD removed', [
            'department_id' => $department->department_id,
            'by_user_id'    => auth()->id(),
        ]);

        Flux::toast(variant: 'success', text: "{$name} is no longer HOD of {$department->name}. Their report access is removed.");

        $this->dispatch(self::TABLE_REFRESH);
        $this->closeAppoint();
    }

    public function render()
    {
        // Modal data — only loaded while the modal is open.
        $appointing   = null;
        $inDepartment = collect();
        $elsewhere    = collect();

        if ($this->appointingDepartmentId) {
            $appointing = Department::with(['faculty', 'head.user'])->find((int) $this->appointingDepartmentId);

            if ($appointing) {
                [$inDepartment, $elsewhere] = Lecturer::query()
                    ->with(['user', 'department', 'headedDepartment'])
                    ->where('lecturers.faculty_id', $appointing->faculty_id)
                    ->leftJoin('users', 'users.id', '=', 'lecturers.users_id')
                    ->orderBy('users.name')
                    ->select('lecturers.*')
                    ->get()
                    ->partition(fn ($l) => (int) $l->department_id === (int) $appointing->department_id);
            }
        }

        return view('livewire.admin.department.department-list', [
            'emptyCount'   => Department::doesntHave('lecturers')->count(),
            'noHeadCount'  => Department::whereNull('head_lecturer_id')->count(),
            'appointing'   => $appointing,
            'inDepartment' => $inDepartment,
            'elsewhere'    => $elsewhere,
        ]);
    }
}
