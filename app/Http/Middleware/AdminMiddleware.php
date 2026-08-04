<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * 
     */


    /*  Admin Middleware is a piece of code that checks if the currently logged-in user is an Admin
        If the user is an Admin, it allows them to access certain (protected) routes.
        If not, it prevents access and redirects them to the home page with an error message.
        This Apply to Lecture-Middleware and Student-Middleware too  */

    /*  Auth::check() returns true if someone is logged in.
        Checks if the logged-in user has the role "Admin": Auth::user()->role === 'Admin'(case sensitive!)
        If both conditions are true: Allows the request to continue (return $next($request);), so the user can access the admin-only route.
        If not: Redirects the user to the home route and flashes an error message saying “Access denied.”  */


    public function handle(Request $request, Closure $next): Response
    
    {
        if (Auth::check() && Auth::user()->role === 'Admin') {
            return $next($request);
        }

        return redirect()->route('home')->withErrors('Access denied.');

        }

}
