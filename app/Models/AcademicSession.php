<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    protected $table = 'academic_sessions';
    protected $primaryKey = 'academic_sessions_id';

    protected $fillable = [
        'academic_year',
        'term',
        'session_code',
        'start_date',
        'end_date',
        'pdp_start_date',
        'pdp_end_date',
        'status',
        'evaluation_open',
        'programme_type_id',
    ];

    /**
     * student_selection is NOT fillable: only the CLiC fetch sets it (every
     * session it brings in uses student lecturer selection).
     *
     * results_released_at is NOT fillable either: only an admin sets it, from
     * Admin → Academic Sessions (AcademicSessionList).
     */
    protected $casts = [
        'student_selection'   => 'boolean',
        'results_released_at' => 'datetime',
    ];

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(Teaching_Assigment::class, 'academic_sessions_id', 'academic_sessions_id');
    }

    public function subjectEnrollments(): HasMany
    {
        return $this->hasMany(Subject_Enrollment::class, 'academic_sessions_id', 'academic_sessions_id');
    }

    public function programmeType(): BelongsTo
    {
        return $this->belongsTo(ProgrammeType::class, 'programme_type_id', 'id');
    }

    public function scopeCurrent($q) { return $q->where('status', 'Y'); }

    public function scopeActiveForProgrammeType($q, $programmeTypeId)
    {
        return $q->where('programme_type_id', $programmeTypeId)
                 ->where('status', 'Y');
    }

    /** True only when this session is current AND accepting submissions. */
    public function isEvaluationOpen(): bool
    {
        return $this->status === 'Y' && $this->evaluation_open === 'Y';
    }

    /**
     * True once an admin has released this session's results to lecturers.
     * Until then a lecturer sees response counts only, never scores.
     */
    public function resultsReleased(): bool
    {
        return $this->results_released_at !== null;
    }

    public function scopeEvaluationOpen($q)
    {
        return $q->where('status', 'Y')->where('evaluation_open', 'Y');
    }
    
    /** IDs of every open session. */
    public static function currentIds(): \Illuminate\Support\Collection
    {
        return static::current()->pluck('academic_sessions_id');
    }

    /** The open session for one programme type, or null. */
    public static function currentFor(?int $programmeTypeId): ?self
    {
        if (! $programmeTypeId) return null;

        return static::current()
            ->where('programme_type_id', $programmeTypeId)
            ->first();
    }

}
