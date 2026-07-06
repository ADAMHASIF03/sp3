<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $table = 'subject';
    protected $fillable = ['subject_name', 'subject_code', 'courses_id'];
    protected $primaryKey = 'subject_id';
    public $timestamps = false;

    public function teachingAssignments()
    {
        return $this->hasMany(Teaching_Assigment::class, 'subject_id', 'subject_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'courses_id', 'courses_id');
    }

     public function enrollments()
    {
        return $this->hasMany(Subject_Enrollment::class, 'subject_id', 'subject_id');
    }

}
