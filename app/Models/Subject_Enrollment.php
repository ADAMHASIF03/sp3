<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject_Enrollment extends Model
{
    public $timestamps = false;
    protected $table = 'subject_enrollment';
    protected $primaryKey = 'id';
    protected $fillable = ['student_id','subject_id','semester_id'];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    // You can relate teaching assignment by matching subject_id and semester_id
    public function subject_enrollment()
    {
        return $this->hasOne(Subject_Enrollment::class, 'subject_id', 'subject_id')
                    ->whereColumn('semester_id', 'semester_id');
    }

       public function teachingAssignment()
    {
        return $this->hasOne(Teaching_Assigment::class, 'subject_id', 'subject_id')
                    ->whereColumn('semester_id', 'semester_id');
    }

    public function user(): BelongsTo{
        return $this->belongsTo(User::class, 'users_id', 'id');
    }
}
