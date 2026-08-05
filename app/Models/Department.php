<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $table = 'departments';
    protected $primaryKey = 'department_id';

    protected $fillable = ['faculty_id', 'code', 'name'];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id', 'faculty_id');
    }

    public function lecturers(): HasMany
    {
        return $this->hasMany(Lecturer::class, 'department_id', 'department_id');
    }

    /** Lecturers designated as head of this department. */
    public function heads(): HasMany
    {
        return $this->lecturers()->where('can_view_department_reports', true);
    }
}
