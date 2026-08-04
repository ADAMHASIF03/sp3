<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Course extends Model
{
    protected $table = 'courses';
    protected $fillable = ['course_name', 'course_code', 'credit_hours'];
    protected $primaryKey = 'course_id';
    public $timestamps = false;

    public function teachingAssignments()
    {
        return $this->hasMany(Teaching_Assigment::class, 'course_id', 'course_id');
    }

     public function enrollments()
    {
        return $this->hasMany(Subject_Enrollment::class, 'course_id', 'course_id');
    }

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(
            Programme::class,
            'course_programme',
            'course_id',      // this model's key in the pivot
            'programme_id',   // related model's key in the pivot
            'course_id',      // this model's PK
            'programme_id'    // related model's PK
        );
    }

    public function scopeEvaluable($query)
    {
        return $query->whereRaw("UPPER(course_code) NOT LIKE 'J%'");
    }
}


