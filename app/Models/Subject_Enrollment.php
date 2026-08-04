<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject_Enrollment extends Model
{
    public $timestamps = false;
    protected $table = 'subject_enrollment';
    protected $primaryKey = 'id';
    protected $fillable = ['student_id','course_id','academic_sessions_id'];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class, 'academic_sessions_id');
    }

    public function teachingAssignment()
    {
        return $this->hasMany(Teaching_Assigment::class, 'course_id', 'course_id')
                ->where('academic_sessions_id', $this->academic_sessions_id);
    }

    public function user(): BelongsTo{
        return $this->belongsTo(User::class, 'users_id', 'id');
    }
}
