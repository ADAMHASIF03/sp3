<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of an account whose password has been cleared, or that
 * the CLiC fetch deactivated (users.deactivated_at).
 *
 * Admin "reset password" sets users.password to NULL so the next sign-in goes
 * through an emailed code. Laravel's AuthenticateSession (also on the web
 * group) logs out sessions when the password HASH changes, but it skips users
 * with no password at all — so without this, anyone already signed in to a
 * reset account (including whoever the reset was meant to lock out) stayed in.
 *
 * Nobody legitimately has a session with a NULL password: every sign-in path
 * (Login::login, Login::setPassword) ends with a password set.
 */
class LogoutResetAccounts
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Also ends the session of an account the CLiC fetch deactivated
        // (student quit, deferred, graduated…) — same treatment, same reason.
        if ($user === null || (filled($user->getAuthPassword()) && ! $user->isDeactivated())) {
            return $next($request);
        }

        // logout() also cycles remember_token, so every "remember me" cookie
        // for this account stops working, not just this browser's.
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // A Livewire update can't follow a redirect to a full page. 419 makes
        // Livewire offer to reload, and the reload lands on the login screen.
        if ($request->hasHeader('X-Livewire')) {
            abort(419);
        }

        return redirect()->route('home');
    }
}
