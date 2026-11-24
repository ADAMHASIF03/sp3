<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * 'role' is deliberately absent — it decides what the account can see, so
     * it is only ever set with forceFill() by the seeder or an import.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password'       => 'hashed',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Switched off by the CLiC fetch (student quit, deferred, graduated…).
     * Cannot sign in or stay signed in. deactivated_at / deactivated_reason
     * are NOT fillable: only the fetch sets them, with forceFill() / a query.
     */
    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Email is a login key (unique index) and where verification codes are sent,
     * so it is always stored trimmed and lowercase; blank becomes NULL.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => filled($value) ? strtolower(trim($value)) : null,
        );
    }

    /** Never signed in — no password chosen yet. */
    public function isActivated(): bool
    {
        return filled($this->password);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'users_id');
    }

    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class, 'users_id');
    }

    public function isAdmin()
    {
        return $this->role === 'Admin';
    }

    public function isLecturer()
    {
        return $this->role === 'Lecturer';
    }

    public function isStudent()
    {
        return $this->role === 'Student';
    }

    public function isFacultyReportViewer(): bool
    {
        return $this->role === 'Lecturer'
            && (bool) $this->lecturer?->can_view_faculty_reports;
    }

    /** Appointed Head of Department (KJ) — access is granted by admin only. */
    public function isDepartmentHead(): bool
    {
        return $this->role === 'Lecturer'
            && (bool) $this->lecturer?->isHeadOfDepartment();
    }
}
