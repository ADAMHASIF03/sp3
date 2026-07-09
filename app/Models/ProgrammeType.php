<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeType extends Model
{
    protected $table = 'programme_types';
    public $timestamps = false;
    protected $fillable = ['name', 'code'];

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'programme_type_id', 'id');
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class, 'programme_type_id', 'id');
    }
}
