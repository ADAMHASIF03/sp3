<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('livewire.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Role-based redirect
            if ($user->role === 'Admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'Lecturer') {
                return redirect()->route('lecturer.dashboard');
            } elseif ($user->role === 'Student') {
                return redirect()->route('student.dashboard');
            } else {
                return redirect()->route('home');
            }
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ]);
    }

    public function logout(Request $request)
    {
       Auth::logout();
        $request->session()->invalidate();
        return redirect()->route('login')
            ->withErrors(['identifier' => 'Your account has no role assigned. Contact the administrator.']);
    }
}
