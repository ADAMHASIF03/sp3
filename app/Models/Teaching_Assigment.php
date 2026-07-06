<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Teaching_Assigment extends Model
{

    protected $table = 'teaching_assignments';
    protected $primaryKey = 'id';
    protected $fillable = ['lecturer_id', 'subject_id', 'semester_id'];
    public $timestamps = false;

    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class, 'lecturer_id', 'lecturer_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id', 'subject_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id', 'semester_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id', 'id');
    }

    public function enrollments()
    {
        return $this->hasMany(Subject_Enrollment::class, 'subject_id', 'subject_id');
    }
}
