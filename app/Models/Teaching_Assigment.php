<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Teaching_Assigment extends Model
{

    protected $table = 'teaching_assignments';
    protected $primaryKey = 'id';

    // department_id is deliberately NOT fillable: it is the department saved when the
    // session is replaced, written only by the snapshot step (bulk UPDATE).
    protected $fillable = ['lecturer_id', 'course_id', 'academic_sessions_id'];
    public $timestamps = false;

    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id', 'lecturer_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_sessions_id', 'academic_sessions_id');
    }

    /** Department saved for this row when its session was closed. Null while active. */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id', 'id');
    }

    public function enrollments()
    {
        return $this->hasMany(Subject_Enrollment::class, 'course_id', 'course_id');
    }
    public function studentAssignments()
    {
        return $this->hasMany(StudentLecturerAssignment::class, 'course_id', 'course_id');
    }

    /**
     * Rows that belong to a department.
     *
     *  active session (status = 'Y')  → the lecturer's CURRENT tag (lecturers.department_id)
     *  closed session (anything else) → the tag SAVED on this row (teaching_assignments.department_id)
     *
     * Closed sessions therefore never move when a lecturer later changes department.
     */
    public function scopeInDepartment(Builder $query, int $departmentId): Builder
    {
        return $query->where(function (Builder $q) use ($departmentId) {
            $q->where(function (Builder $active) use ($departmentId) {
                $active->whereHas('academicSession', fn ($s) => $s->where('status', 'Y'))
                    ->whereHas('lecturer', fn ($l) => $l->where('department_id', $departmentId));
            })->orWhere(function (Builder $closed) use ($departmentId) {
                $closed->whereHas('academicSession', fn ($s) => $s->where(
                    fn ($w) => $w->where('status', '!=', 'Y')->orWhereNull('status')
                ))->where('teaching_assignments.department_id', $departmentId);
            });
        });
    }

    /**
     * Rows whose session results an admin has released (academic_sessions.
     * results_released_at). Head of department and dean reports use this:
     * they also teach, so they wait for the release like every lecturer.
     * Admin reports do not.
     */
    public function scopeResultsReleased(Builder $query): Builder
    {
        return $query->whereIn(
            'teaching_assignments.academic_sessions_id',
            AcademicSession::query()->whereNotNull('results_released_at')->select('academic_sessions_id'),
        );
    }
}
