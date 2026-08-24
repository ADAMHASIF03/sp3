<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'date_of_birth',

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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn($word) => Str::substr($word, 0, 1))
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
            && (bool) $this->lecturer?->can_view_department_reports;
    }
}
