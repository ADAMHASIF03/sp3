<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a lecturer with no department to the dashboard — where the
 * "My department" card asks them to choose — before they can use anything
 * else in the lecturer area.
 *
 * Lecturers with no faculty are let through: they cannot pick a department
 * (the list is faculty-scoped), so trapping them would lock them out.
 * Admin sees them in the untagged list instead.
 */
class EnsureLecturerHasDepartment
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('lecturer.dashboard')) {
            return $next($request);
        }

        $lecturer = $request->user()?->lecturer;

        if ($lecturer && filled($lecturer->faculty_id) && blank($lecturer->department_id)) {
            return redirect()->route('lecturer.dashboard');
        }

        return $next($request);
    }
}
