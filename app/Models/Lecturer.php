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
    protected $fillable = ['staff_number','faculty_id','users_id','can_view_faculty_reports','can_view_department_reports','department_id'];
    protected $casts = [ 'can_view_faculty_reports' => 'boolean', 'can_view_department_reports' => 'boolean', 'department_id' => 'integer'];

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

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

   /* ---------- Report visibility ---------- */

    /** Single source of truth for precedence. Faculty outranks department. */
    public function reportScope(): string
    {
        if ($this->can_view_faculty_reports)    return 'faculty';
        if ($this->can_view_department_reports) return 'department';
        return 'none';
    }

    public function canViewReports(): bool
    {
        return $this->reportScope() !== 'none';
    }

    /** Constrain a Lecturer query to what $viewer is permitted to see. */
    public function scopeVisibleTo($query, Lecturer $viewer)
    {
        return match ($viewer->reportScope()) {
            'faculty' => $viewer->faculty_id
                ? $query->where('faculty_id', $viewer->faculty_id)
                : $query->whereRaw('1 = 0'),

            'department' => $viewer->department_id
                ? $query->where('department_id', $viewer->department_id)
                : $query->whereRaw('1 = 0'),

            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Label for the report heading. */
    public function reportScopeLabel(): string
    {
        return match ($this->reportScope()) {
            'faculty'    => 'Laporan Fakulti — ' . ($this->faculty->faculty_name ?? '—'),
            'department' => 'Laporan Jabatan — ' . ($this->department->name ?? '—'),
            default      => 'Laporan',
        };
    }
}
