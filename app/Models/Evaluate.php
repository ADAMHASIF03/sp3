<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;


class Evaluate extends Model {

    protected $table = 'evaluation';
    protected $primaryKey = 'evaluation_id';
    protected $fillable = ['student_id','question_id','course_id','lecturer_id','academic_sessions_id','score','evaluated_at' ];
    protected $casts = ['evaluated_at' => 'datetime','score'=> 'integer',];
    

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }
    public function question() {
        return $this->belongsTo(Question::class, 'question_id');
    }
    public function course() {
        return $this->belongsTo(Course::class, 'course_id');
    }
    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id', 'lecturer_id');
    }
    public function academicSession() {
        return $this->belongsTo(AcademicSession::class, 'academic_sessions_id');
    }


}
