<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $table = 'departments';
    protected $primaryKey = 'department_id';

    // head_lecturer_id is deliberately NOT fillable: HOD appointment grants report
    // access, so it is only ever set explicitly by an admin action.
    protected $fillable = ['faculty_id', 'code', 'name'];

    protected $casts = [
        'faculty_id'       => 'integer',
        'head_lecturer_id' => 'integer',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id', 'faculty_id');
    }

    public function lecturers(): HasMany
    {
        return $this->hasMany(Lecturer::class, 'department_id', 'department_id');
    }

    /** The appointed Head of Department (KJ). */
    public function head(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class, 'head_lecturer_id', 'lecturer_id');
    }
}
