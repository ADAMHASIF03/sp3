<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $table = 'academic_sessions';
    protected $primaryKey = 'semester_id';
    public $timestamps = false;

    protected $fillable = [
        'academic_year',
        'term',
        'session_code',
        'start_date',
        'end_date',
        'status',
        'programme_type_id',
    ];

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(Teaching_Assigment::class, 'semester_id', 'semester_id');
    }

    public function subjectEnrollments(): HasMany
    {
        return $this->hasMany(Subject_Enrollment::class, 'semester_id', 'semester_id');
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
}
