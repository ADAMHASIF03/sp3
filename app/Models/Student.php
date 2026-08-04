<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{

    protected $table = 'student';
    protected $primaryKey = 'student_id';
    protected $fillable = ['users_id','matric_number', 'programme_id','created_at','updated_at'];
    public $timestamps = false;

    /**
     * Relationship to User table
     */

    public function user(): BelongsTo{
        return $this->belongsTo(User::class, 'users_id', 'id');}

    /**
     * Student's subject enrollments
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Subject_Enrollment::class, 'student_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id', 'programme_id');
    }


    /**
     * Student's evaluations
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluate::class, 'student_id');
    }

    /**
     * Accessor to get student name from user
     */
    public function getNameAttribute(): string
    {
        return $this->user->name ?? 'Unknown Student';
    }

    /**
     * Helper method to get display name with matric number
     */
    public function getDisplayNameAttribute(): string
    {
        $name = $this->user->name ?? 'Unknown';
        return $name . ' (' . ($this->matric_number ?? 'No Matric') . ')';
    }

    /**
     * Check if student has complete profile
     */
    public function hasCompleteProfile(): bool
    {
        return !empty($this->matric_number) && !empty($this->user_id);
    }
}
