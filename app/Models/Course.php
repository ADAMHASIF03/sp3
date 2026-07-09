<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $table = "courses";
    public $timestamps = false;
    protected $primaryKey = 'courses_id';
    protected $fillable = ['courses_name','courses_code','faculty_id','programme_type_id'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'courses_id', 'courses_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'courses_id', 'courses_id');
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
