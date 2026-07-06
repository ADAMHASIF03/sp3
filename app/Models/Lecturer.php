<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecturer extends Model
{

    public $timestamps = true;
    protected $table = 'lecturers';
    protected $primaryKey = 'lecturer_id';
    protected $fillable = ['staff_number','faculty_id','users_id'];

    public function user(): BelongsTo{
        return $this->belongsTo(User::class, 'users_id', 'id');}

     public function faculty(): BelongsTo{
        return $this->belongsTo(Faculty::class, 'faculty_id', 'faculty_id');}

    public function teachingAssignments(): HasMany{
        return $this->hasMany(Teaching_Assigment::class, 'lecturer_id' , 'lecturer_id');}

    public function evaluationsReceived(): HasMany{
        return $this->hasMany(Evaluate::class, 'lecturer_id');}

    public function getNameAttribute(): string{
        return $this->user->name ?? 'Unknown Lecturer';}

}
