<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeType extends Model
{
    protected $table = 'programme_types';
    public $timestamps = false;
    protected $fillable = ['name', 'code' , 'upstream_code'];

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class, 'programme_type_id', 'id');
    }

    public function academicSessions(): HasMany
    {
        return $this->hasMany(AcademicSession::class, 'programme_type_id', 'id');
    }
}
