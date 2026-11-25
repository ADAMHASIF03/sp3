<?php

namespace App\Models;

use App\Support\StaffNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Lecturer extends Model
{

    public $timestamps = true;
    protected $table = 'lecturers';
    protected $primaryKey = 'lecturer_id';

    // department_tagged_by / department_tagged_at are deliberately NOT fillable:
    // they are audit fields, set explicitly by whoever performs the tagging.
    protected $fillable = ['staff_number','faculty_id','users_id','can_view_faculty_reports','department_id'];

    protected $casts = [
        'can_view_faculty_reports' => 'boolean',
        'faculty_id'               => 'integer',
        'department_id'            => 'integer',
        'department_tagged_at'     => 'datetime',
    ];

    /** Always store the normalized form — see App\Support\StaffNumber. */
    public function setStaffNumberAttribute($value): void
    {
        $this->attributes['staff_number'] = $value === null ? null : StaffNumber::normalize((string) $value);
    }

    public function user(): BelongsTo{
        return $this->belongsTo(User::class, 'users_id', 'id');}

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id', 'faculty_id');
    }

    public function teachingAssignments(): HasMany{
        return $this->hasMany(Teaching_Assigment::class, 'lecturer_id' , 'lecturer_id');}

    public function evaluationsReceived(): HasMany{
        return $this->hasMany(Evaluate::class, 'lecturer_id');}

    public function getNameAttribute(): string{
        return $this->user->name ?? 'Unknown Lecturer';}

    /** The department this lecturer belongs to (self-tagged or set by admin). */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /** The department this lecturer is appointed HOD of, if any. Set by admin only. */
    public function headedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'head_lecturer_id', 'lecturer_id');
    }

    public function isHeadOfDepartment(): bool
    {
        return $this->relationLoaded('headedDepartment')
            ? $this->headedDepartment !== null
            : $this->headedDepartment()->exists();
    }

    /* ---------- Department tagging ---------- */

    /**
     * Departments this lecturer may pick from — only those in their own faculty.
     * Never trust a department_id from input without checking it is in this list.
     */
    public function selectableDepartments()
    {
        return Department::query()
            ->where('faculty_id', $this->faculty_id)
            ->orderBy('name');
    }

    /**
     * Why this lecturer may NOT change their department right now, or null if they may.
     *
     *  - no faculty     → cannot pick (admin must set faculty first)
     *  - never tagged   → always allowed (first-time tagging)
     *  - appointed HOD  → admin handles it, otherwise the HOD link breaks
     *  - teaching in a session whose evaluation window is open → locked until it closes
     *  - results recorded in an active session → locked until that session closes
     */
    public function departmentChangeBlockedReason(): ?string
    {
        if (blank($this->faculty_id)) {
            return 'Profil anda tiada fakulti. Sila hubungi pentadbir sistem.';
        }

        // First-time tagging is always allowed — otherwise the required
        // department step could lock someone out of the lecturer area.
        if (blank($this->department_id)) {
            return null;
        }

        if ($this->isHeadOfDepartment()) {
            return 'Anda dilantik sebagai Ketua Jabatan. Sila hubungi pentadbir sistem untuk menukar jabatan.';
        }

        $teachingInOpenWindow = $this->teachingAssignments()
            ->whereHas('academicSession', fn ($q) => $q->evaluationOpen())
            ->exists();

        if ($teachingInOpenWindow) {
            return 'Pertukaran jabatan dikunci semasa tempoh penilaian dibuka bagi kursus anda.';
        }

        // Results in an active session follow the lecturer's CURRENT department
        // until that session is closed (Teaching_Assigment::scopeInDepartment).
        // A change now would hand them to another HOD, even after the window
        // has closed (audit F6, ASVS 5.0.0 8.2.3).
        $hasActiveResults = $this->evaluationsReceived()
            ->whereIn('academic_sessions_id', AcademicSession::current()->select('academic_sessions_id'))
            ->exists();

        if ($hasActiveResults) {
            return 'Pertukaran jabatan dikunci kerana keputusan penilaian sesi semasa telah direkodkan. Sila hubungi pentadbir sistem.';
        }

        return null;
    }

    public function canChangeDepartment(): bool
    {
        return $this->departmentChangeBlockedReason() === null;
    }

    /* ---------- Report visibility ---------- */

    /**
     * Single source of truth for report scope.
     *
     *  department — appointed HOD (departments.head_lecturer_id, granted by admin)
     *  faculty    — can_view_faculty_reports flag (kept for a future faculty view)
     *  none       — everyone else
     */
    public function reportScope(): string
    {
        if ($this->isHeadOfDepartment()) {
            return 'department';
        }

        return $this->can_view_faculty_reports && $this->faculty_id ? 'faculty' : 'none';
    }

    /** Label for the report heading. */
    public function reportScopeLabel(): string
    {
        return match ($this->reportScope()) {
            'department' => 'Laporan Jabatan — ' . ($this->headedDepartment?->name ?? '—'),
            'faculty'    => 'Laporan Fakulti — ' . ($this->faculty->faculty_name ?? '—'),
            default      => 'Laporan',
        };
    }

    public function canViewReports(): bool
    {
        return $this->reportScope() !== 'none';
    }

    /**
     * Constrain a Lecturer query to what $viewer may see at FACULTY scope.
     *
     * Department scope is not resolved here: a lecturer's department depends on the
     * academic session (live tag for the active session, saved tag on
     * teaching_assignments for closed ones), so it is applied on the
     * teaching_assignments query — see Teaching_Assigment::scopeInDepartment().
     */
    public function scopeVisibleTo($query, Lecturer $viewer)
    {
        if (! $viewer->can_view_faculty_reports || blank($viewer->faculty_id)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('faculty_id', $viewer->faculty_id);
    }

    /** Lecturers with no department yet. */
    public function scopeUntagged($query)
    {
        return $query->whereNull('department_id');
    }
}
