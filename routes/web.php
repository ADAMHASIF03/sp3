<?php

//the rest
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

//roles admin
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\Programme\ProgrammeList;
use App\Livewire\Admin\Courses\CoursesList;
use App\Livewire\Admin\AcademicSession\AcademicSessionList;
use App\Livewire\Admin\Faculty\FacultyList;
use App\Livewire\Admin\Lecturer\LecturerList;
use App\Livewire\Admin\Lecturer\LecturerShow;
use App\Livewire\Admin\Report\ReportList;
use App\Livewire\Admin\Report\ViewReport;
use App\Livewire\Admin\Student\StudentList;
use App\Livewire\Admin\Student\StudentShow;
use App\Livewire\Admin\Import\ImportCsv;
use App\Livewire\Admin\Department\DepartmentList;


//roles lecturer
use App\Livewire\Lecturer\SubjectScore;
use App\Livewire\Lecturer\TeachingAssignment;
use App\Livewire\Lecturer\LecturerDashboard;
use App\Livewire\Lecturer\FacultyViewReport;
use App\Livewire\Lecturer\FacultyReportList;

//roles student
use App\Livewire\Student\StudentDashboard;
use App\Livewire\Student\AddEvaluation;
use App\Livewire\Student\EvaluateList;



use App\Livewire\Auth\Login;

/*
    What is middleware?
    Middleware acts like a security/filter layer.
    It checks conditions (like “is the user logged in?”)
    before letting someone access the route.

    What is a group?
    A group lets you apply the same middleware to multiple routes easily.

    middleware(['auth','admin'])
    we actually passing and array argument to the middleware method.
    auth refer to built in facades in laravel.
    admin refer to alias array for middleware in /bootstrap/cache/app.php

    group(function () { }
    group() refer to we grouping all the address and will check the middleware array arguments

    middleware(['auth','admin']) group(function () {
    Route::get('/admin/dashboard',AdminDashboard::class) this refer to get method and address
    and will show the AdminDashboard Livewire component.
    }
*/


Route::get('/', Login::class)->middleware('guest')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        if ($user->role === 'Admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'Lecturer') {
            return redirect()->route('lecturer.dashboard');
        } elseif ($user->role === 'Student') {
            return redirect()->route('student.dashboard');
        }

        return redirect('/');

    })->name('dashboard');
});

Route::middleware(['auth'])->group(function () {

    Route::redirect('settings', 'settings/profile');
    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');

});

Route::middleware(['auth','admin'])->group(function(){

    Route::get('/admin/dashboard', AdminDashboard::class)->name('admin.dashboard');

    Route::get('/admin/faculty/facultylist', FacultyList::class)->name('admin.faculty.list');
    Route::get('/admin/programme/programmelist', ProgrammeList::class)->name('admin.programme.list');
    Route::get('/admin/courses/courseslist', CoursesList::class)->name('admin.courses.list');
    Route::get('/admin/department/departmentlist', DepartmentList::class)
    ->name('admin.department.list');
    Route::get('/admin/academic-session/academicsessionlist', AcademicSessionList::class)->name('admin.academic-session.list');
    Route::get('/admin/lecturer/lecturerlist', LecturerList::class)->name('admin.lecturer.list');
    Route::get('/admin/lecturer/{lecturer:lecturer_id}', LecturerShow::class)->name('admin.lecturer.show');
    Route::get('/admin/student/studentlist', StudentList::class)->name('admin.student.list');
    Route::get('/admin/student/{student:student_id}', StudentShow::class)->name('admin.student.show');


    Route::get('/admin/report/reportlist', ReportList::class)->name('admin.report.list');
    Route::get('/admin/report/viewreport/{lecturer_id}/{course_id}/{academic_sessions_id}', ViewReport::class)->name('admin.report.view');

    Route::get('/admin/import/csv', ImportCsv::class)->name('admin.import.csv');
});
Route::middleware(['auth','lecturer'])->group(function(){

    Route::get('/lecturer/dashboard',LecturerDashboard::class)->name('lecturer.dashboard');
    Route::get('/lecturer/teaching-assignment',TeachingAssignment::class)->name('lecturer.teaching-assignment');
    Route::get('/lecturer/subjectscore/{course_id}/{academic_sessions_id}',Subjectscore::class)->name('lecturer.subjectscore');
    Route::get('/lecturer/department-reports', FacultyReportList::class)
        ->name('lecturer.department-reports');
    Route::get('/lecturer/department-report/{lecturer_id}/{course_id}/{academic_sessions_id}', FacultyViewReport::class)
        ->name('lecturer.department-report.view');
});

Route::middleware(['auth','student'])->group(function(){

    Route::get('/student/dashboard',Studentdashboard::class)->name('student.dashboard');
    Route::get('/student/evaluatelist',Evaluatelist::class)->name('student.evaluatelist');
    Route::get('/student/addevaluation/{course_id}/{academic_sessions_id}/{lecturer_id}', AddEvaluation::class)
    ->name('student.addevaluation');
});


require __DIR__.'/auth.php';
