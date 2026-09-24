<?php

require_once __DIR__.'/../../Support/Fixtures.php';

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureLecturerHasDepartment;
use App\Http\Middleware\LectureMiddleware;
use App\Http\Middleware\StudentMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/*
|--------------------------------------------------------------------------
| WHITE BOX — every branch of the role middleware
|--------------------------------------------------------------------------
|
| The middleware classes are called directly with a hand-made request, so each
| `if` is exercised on its own (statement + branch coverage), without going
| through the router. The test knows the code reads `Auth::user()->role` and
| compares it with `===`, so it also tries a wrong-case role.
*/

/** Run a middleware; return 'next' when it let the request through, else the redirect target. */
function runMiddleware(object $middleware, ?Request $request = null): string
{
    $request ??= Request::create('/x');

    $response = $middleware->handle($request, fn () => new Response('passed'));

    return $response->getContent() === 'passed' ? 'next' : $response->headers->get('Location');
}

function requestOnRoute(?string $routeName, ?User $user): Request
{
    $request = Request::create('/x');

    if ($routeName) {
        $request->setRouteResolver(fn () => (new Route('GET', '/x', []))->name($routeName));
    }
    $request->setUserResolver(fn () => $user);

    return $request;
}

/* ---------- Admin / Lecturer / Student: one guard each ---------- */

dataset('role guards', [
    'admin' => [AdminMiddleware::class,   'Admin'],
    'lecturer' => [LectureMiddleware::class, 'Lecturer'],
    'student' => [StudentMiddleware::class, 'Student'],
]);

it('lets the matching role through', function (string $class, string $role) {
    Auth::login(qaUser($role));

    expect(runMiddleware(new $class))->toBe('next');
})->with('role guards');

it('redirects a guest to home', function (string $class) {
    Auth::logout();

    expect(runMiddleware(new $class))->toBe(route('home'));
})->with(array_column([['a' => AdminMiddleware::class], ['a' => LectureMiddleware::class], ['a' => StudentMiddleware::class]], 'a'));

it('redirects every other role to home', function (string $class, string $own) {
    foreach (array_diff(['Admin', 'Lecturer', 'Student'], [$own]) as $other) {
        Auth::login(qaUser($other));

        expect(runMiddleware(new $class))->toBe(route('home'));
    }
})->with('role guards');

it('compares the role exactly — a lower-case or blank role is refused', function (string $class, string $own) {
    foreach ([strtolower($own), strtoupper($own), ' '.$own, ''] as $wrong) {
        $user = qaUser($own);
        $user->role = $wrong;          // in memory only: this is the value the middleware reads
        Auth::setUser($user);

        expect(runMiddleware(new $class))->toBe(route('home'));
    }
})->with('role guards');

it('flashes an "Access denied." error with the redirect', function () {
    Auth::logout();

    $response = (new AdminMiddleware)->handle(Request::create('/x'), fn () => new Response);

    expect($response->getSession()->get('errors')->first())->toBe('Access denied.');
});

/* ---------- EnsureLecturerHasDepartment: its four decisions ---------- */

beforeEach(function () {
    $this->world = qaWorld();
});

it('lets the dashboard through even for a lecturer with no department (avoids a redirect loop)', function () {
    $lecturer = qaLecturer($this->world, '1454', tagged: false);
    $lecturer->update(['faculty_id' => $this->world['faculty_id'], 'department_id' => null]);

    $request = requestOnRoute('lecturer.dashboard', $lecturer->user);

    expect(runMiddleware(new EnsureLecturerHasDepartment, $request))->toBe('next');
});

it('sends a lecturer who has a faculty but no department to the dashboard', function () {
    $lecturer = qaLecturer($this->world, '1454', tagged: false);
    $lecturer->update(['faculty_id' => $this->world['faculty_id'], 'department_id' => null]);

    $request = requestOnRoute('lecturer.teaching-assignment', $lecturer->user->fresh());

    expect(runMiddleware(new EnsureLecturerHasDepartment, $request))->toBe(route('lecturer.dashboard'));
});

it('lets a lecturer with no faculty through — they cannot pick a department', function () {
    $lecturer = qaLecturer($this->world, '1454', tagged: false);   // faculty NULL, department NULL

    $request = requestOnRoute('lecturer.teaching-assignment', $lecturer->user->fresh());

    expect(runMiddleware(new EnsureLecturerHasDepartment, $request))->toBe('next');
});

it('lets a fully tagged lecturer through', function () {
    $lecturer = qaLecturer($this->world);

    $request = requestOnRoute('lecturer.teaching-assignment', $lecturer->user->fresh());

    expect(runMiddleware(new EnsureLecturerHasDepartment, $request))->toBe('next');
});

it('lets a user with no lecturer profile through (null-safe access)', function () {
    $request = requestOnRoute('lecturer.teaching-assignment', qaUser('Lecturer'));

    expect(runMiddleware(new EnsureLecturerHasDepartment, $request))->toBe('next');
});

it('lets a request with no user or no route through', function () {
    expect(runMiddleware(new EnsureLecturerHasDepartment, requestOnRoute(null, null)))->toBe('next');
});
