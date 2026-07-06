<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Evaluate extends Model {

    protected $table = 'evaluation';
    protected $primaryKey = 'evaluation_id';
    protected $fillable = ['student_id','question_id','subject_id','lecturer_id','semester_id','score' ];
    public $timestamps = false;

    public function student() {
        return $this->belongsTo(User::class, 'student_id');
    }
    public function question() {
        return $this->belongsTo(Question::class, 'question_id');
    }
    public function subject() {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
    public function lecturer() {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
    public function semester() {
        return $this->belongsTo(Semester::class, 'semester_id');
    }


}
