<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Programme extends Model
{


    protected $table = "programmes";
    public $timestamps = false;
    protected $primaryKey = 'programme_id';
    protected $fillable = ['programme_name','programme_code','faculty_id','programme_type_id','level'];


    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'programme_id', 'programme_id');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_programme', 'programme_id', 'course_id', 'programme_id', 'course_id');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id', 'faculty_id');
    }

    public function programmeType(): BelongsTo
    {
        return $this->belongsTo(ProgrammeType::class, 'programme_type_id', 'id');
    }

}
