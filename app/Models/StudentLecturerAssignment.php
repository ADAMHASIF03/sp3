<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentLecturerAssignment extends Model
{
    protected $table = 'student_lecturer_assignments';

    public $timestamps = false;   // no created_at/updated_at columns

    protected $fillable = [
        'student_id',
        'lecturer_id',
        'course_id',
        'academic_sessions_id',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id', 'lecturer_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'course_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_sessions_id', 'academic_sessions_id');
    }
}
