<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentInvitation;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class StudentRegistrationController extends Controller
{
    public function showRegistrationForm($token)
    {
        // Find valid invitation
        $invitation = StudentInvitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        if (!$invitation) {
            return redirect()->route('login')->with('error', 'Invalid or expired invitation link.');
        }

        return view('auth.student-register', compact('invitation'));
    }

    public function completeRegistration(Request $request, $token)
    {
        // Validate invitation
        $invitation = StudentInvitation::where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        if (!$invitation) {
            return redirect()->route('login')->with('error', 'Invalid or expired invitation link.');
        }

        // Validate input
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'accepted'
        ]);

        try {
            // Create user account
            $user = User::create([
                'name' => $invitation->full_name,
                'email' => $invitation->institutional_email,
                'password' => Hash::make($request->password),
                'role' => 'student',
                'email_verified_at' => now() // Auto-verify since admin invited
            ]);


        Log::info('User created with ID: ' . $user->id);

        Log::info('Creating student record...');


            // Create student record
            Student::create([
                'users_id' => $user->id,
                'matric_number' => $invitation->matric_number,
                'courses_id' => $invitation->courses_id
            ]);

            // Delete invitation (clean up)
            $invitation->delete();

            // Auto login the new lecturer
            Auth::login($user);

            return redirect()->route('student.dashboard')->with('success', 'Welcome! Your account has been created successfully.');

        } catch (\Exception $e) {
            Log::error('Registration completion error: ' . $e->getMessage());
            return back()->with('error', 'Something went wrong. Please try again.');
        }
    }
}
