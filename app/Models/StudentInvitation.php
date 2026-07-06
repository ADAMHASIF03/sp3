<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentInvitation extends Model
{

    protected $table = 'student_invitations';
     protected $fillable = [
        'personal_email',
        'institutional_email',
        'full_name',
        'matric_number',
        'courses_id',
        'token',
        'expires_at'
    ];

      protected $casts = [
        'expires_at' => 'datetime'
    ];

    public function courses(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'courses_id', 'courses_id');
    }

    // Check if invitation is still valid
    public function isValid(): bool
    {
        return $this->expires_at > now();
    }

     // Check if personal email is already invited
    public static function isPersonalEmailInvited(string $personalEmail): bool
    {
        return self::where('personal_email', $personalEmail)
            ->where('expires_at', '>', now())
            ->exists();
    }

    // Check if institutional email is already invited
    public static function isInstitutionalEmailInvited(string $institutionalEmail): bool
    {
        return self::where('institutional_email', $institutionalEmail)
            ->where('expires_at', '>', now())
            ->exists();
    }

    // Generate institutional email from staff number
    public static function generateInstitutionalEmail(string $matric_number): string
    {
        return strtolower($matric_number) . '@university.edu.my';
    }

}
