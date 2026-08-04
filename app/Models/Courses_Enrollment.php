<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Courses_Enrollment extends Model
{
    protected $table = 'courses_enrollments';
    protected $primaryKey = 'id';
    protected $fillable = ['student_id', 'programme_id'];
    const CREATED_AT = 'enrolled_at';
    const UPDATED_AT = null;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id', 'student_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id', 'programme_id');
    }
}
