<?php

//the rest
use App\Http\Controllers\ReportDownloadController;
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
use App\Livewire\Admin\Clic\ClicFetch;
use App\Livewire\Admin\Department\DepartmentList;
use App\Livewire\Admin\AdminHelpVideo;


//roles lecturer
use App\Livewire\Lecturer\SubjectScore;
use App\Livewire\Lecturer\TeachingAssignment;
use App\Livewire\Lecturer\LecturerDashboard;
use App\Livewire\Lecturer\FacultyViewReport;
use App\Livewire\Lecturer\FacultyReportList;
use App\Livewire\Lecturer\LecturerHelpContact;
use App\Livewire\Lecturer\LecturerHelpQuestion;
use App\Livewire\Lecturer\LecturerHelpVideo;
use App\Livewire\Lecturer\DepartmentReportList;
use App\Livewire\Lecturer\DepartmentViewReport;

//roles student
use App\Livewire\Student\StudentDashboard;
use App\Livewire\Student\AddEvaluation;
use App\Livewire\Student\EvaluateList;
use App\Livewire\Student\ChooseLecturers;
use App\Livewire\Student\StudentHelpContact;
use App\Livewire\Student\StudentHelpQuestion;
use App\Livewire\Student\StudentHelpVideo;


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

    /*
     | Download a finished report PDF.
     |
     | Deliberately not under 'admin' or 'lecturer': admins, faculty viewers and
     | HODs all export reports, and the role check already happened when the
     | export was queued. 'auth' only keeps guests out — ReportDownloadController
     | does the object-level check, matching the export's stored user_id against
     | the caller. A UUID belonging to someone else returns 404, not 403, so a
     | guess cannot confirm that another user's export exists.
     */
    Route::get('/reports/export/{export}', ReportDownloadController::class)
        ->name('reports.export.download');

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
    Route::get('/admin/import/clic', ClicFetch::class)->name('admin.import.clic');

    //help desk
    Route::get('/admin/help/manual', function () {
    $path = storage_path('app/manual-book/admin-manual.pdf'); // atau nama file admin punya

        abort_unless(file_exists($path), 404, 'Manual belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="admin-manual.pdf"',
        ]);

    })->name('admin.help.manual');

    Route::get('/admin/help/video', AdminHelpVideo::class)->name('admin.help.video');

    Route::get('/admin/help/video/stream', function () {
        $path = storage_path('app/manual-video/admin-manual.mp4');

        abort_unless(file_exists($path), 404, 'Video belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'video/mp4',
        ]);
    })->name('admin.help.video.stream');
});

// lecturer.department: a lecturer with no department is sent to the dashboard to
// choose one first (the middleware itself lets the dashboard through).
Route::middleware(['auth','lecturer','lecturer.department'])->group(function(){

    Route::get('/lecturer/dashboard',LecturerDashboard::class)->name('lecturer.dashboard');
    Route::get('/lecturer/teaching-assignment',TeachingAssignment::class)->name('lecturer.teaching-assignment');
    Route::get('/lecturer/subjectscore/{course_id}/{academic_sessions_id}',SubjectScore::class)->name('lecturer.subjectscore');
    Route::get('/lecturer/faculty-reports', FacultyReportList::class)
        ->name('lecturer.faculty-reports');
    Route::get('/lecturer/faculty-report/{lecturer_id}/{course_id}/{academic_sessions_id}', FacultyViewReport::class)
        ->name('lecturer.faculty-report.view');
    Route::get('/lecturer/department-reports', DepartmentReportList::class)
        ->name('lecturer.department-reports');
    Route::get('/lecturer/department-report/{lecturer_id}/{course_id}/{academic_sessions_id}', DepartmentViewReport::class)
        ->whereNumber(['lecturer_id', 'course_id', 'academic_sessions_id'])
        ->name('lecturer.department-report.view');

    // Help Desk
    Route::get('/lecturer/help/contact', LecturerHelpContact::class)->name('lecturer.help.contact');
    Route::get('/lecturer/help/faqs', LecturerHelpQuestion::class)->name('lecturer.help.faqs');

    Route::get('/lecturer/help/manual', function () {
        $path = storage_path('app/manual-book/lecturer-manual.pdf');

        abort_unless(file_exists($path), 404, 'Manual belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lecturer-manual.pdf"',
        ]);
    })->name('lecturer.help.manual');

    Route::get('/lecturer/help/video', LecturerHelpVideo::class)->name('lecturer.help.video');
    Route::get('/lecturer/help/video/stream', function () {
        $path = storage_path('app/manual-video/lecturer-manual.mp4');

        abort_unless(file_exists($path), 404, 'Video belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'video/mp4',
        ]);
    })->name('lecturer.help.video.stream');
});

Route::middleware(['auth','student'])->group(function(){

    Route::get('/student/dashboard',StudentDashboard::class)->name('student.dashboard');
    Route::get('/student/evaluatelist',Evaluatelist::class)->name('student.evaluatelist');
    Route::get('/student/choose-lecturers/{course_id}', ChooseLecturers::class)
        ->whereNumber('course_id')
        ->name('student.chooselecturers');
    Route::get('/student/addevaluation/{course_id}/{academic_sessions_id}/{lecturer_id}', AddEvaluation::class)
        ->name('student.addevaluation');

    // Help Desk
    Route::get('/student/help/contact', StudentHelpContact::class)->name('student.help.contact');
    Route::get('/student/help/faqs', StudentHelpQuestion::class)->name('student.help.faqs');

    Route::get('/student/help/manual', function () {
        $path = storage_path('app/manual-book/student-manual.pdf');

        abort_unless(file_exists($path), 404, 'Manual belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="student-manual.pdf"',
        ]);
    })->name('student.help.manual');

     Route::get('/student/help/video', StudentHelpVideo::class)->name('student.help.video');
     Route::get('/student/help/video/stream', function () {
        $path = storage_path('app/manual-video/student-manual.mp4');

        abort_unless(file_exists($path), 404, 'Video belum dimuat naik.');

        return response()->file($path, [
            'Content-Type' => 'video/mp4',
        ]);
    })->name('student.help.video.stream');
});


require __DIR__.'/auth.php';
