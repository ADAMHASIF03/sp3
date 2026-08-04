<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Teaching_Assigment extends Model
{

    protected $table = 'teaching_assignments';
    protected $primaryKey = 'id';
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
}
