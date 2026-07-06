<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Semester extends Model
{
    protected $table = 'semester';
    protected $primaryKey = 'semester_id';
    public $timestamps = false;


    protected $fillable = [
        'academic_year',
        'term',
        'start_date',
        'end_date',
        'status',
        'programme_type'
    ];

    public function teachingAssignments(){
        return $this->hasMany(Teaching_Assigment::class, 'semester_id', 'semester_id');

    }

     public function subjectEnrollments(){
        return $this->hasMany(Subject_Enrollment::class, 'semester_id', 'semester_id');

    }

    public function scopeCurrent($q) { return $q->where('status', 'Y'); }

}
