<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faculty extends Model

{
    public $timestamps = false;
    protected $table = 'faculty';
    protected $primaryKey = 'faculty_id';
    protected $fillable = ['faculty_name', 'faculty_code'];

    public function lecturers(): HasMany
    {
        return $this->hasMany(Lecturer::class, 'faculty_id', 'faculty_id');
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class, 'faculty_id', 'faculty_id');
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class, 'faculty_id', 'faculty_id');
    }
}
