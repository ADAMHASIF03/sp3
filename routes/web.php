<?php

//the rest
use App\Http\Controllers\EvaluationReportController;
use App\Http\Controllers\LecturerRegistrationController;
use App\Http\Controllers\StudentRegistrationController;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

//roles admin
use App\Livewire\Admin\AdminDashboard;

use App\Livewire\Admin\Course\AddCourse;
use App\Livewire\Admin\Course\CourseList;
use App\Livewire\Admin\Course\EditCourse;

use App\Livewire\Admin\Faculty\AddFaculty;
use App\Livewire\Admin\Faculty\FacultyList;
use App\Livewire\Admin\Faculty\EditFaculty;

use App\Livewire\Admin\Lecturer\AddLecturer;
use App\Livewire\Admin\Lecturer\LecturerList;
use App\Livewire\Admin\Lecturer\EditLecturer;

use App\Livewire\Admin\Report\ReportList;
use App\Livewire\Admin\Report\ViewReport;

use App\Livewire\Admin\Semester\AddSemester;
use App\Livewire\Admin\Semester\SemesterList;
use App\Livewire\Admin\Semester\EditSemester;

use App\Livewire\Admin\Student\AddStudent;
use App\Livewire\Admin\Student\EditStudent;
use App\Livewire\Admin\Student\StudentList;

use App\Livewire\Admin\Subject\AddSubject;
use App\Livewire\Admin\Subject\SubjectList;
use App\Livewire\Admin\Subject\EditSubject;


//roles lecturer
use App\Livewire\Lecturer\SubjectScore;
use App\Livewire\Lecturer\TeachingAssignment;
use App\Livewire\Lecturer\LecturerDashboard;
use App\Livewire\Lecturer\AddStudentToSubject;

//roles student
use App\Livewire\Student\StudentDashboard;
use App\Livewire\Student\AddEvaluation;
use App\Livewire\Student\EvaluateList;


//auth login
use App\Livewire\Auth\StudentLogin;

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


Route::middleware('guest')->group(function () {
    Route::get('/student/login', StudentLogin::class)->name('student.login');
});

Route::get('/', function () {return view('welcome');})->name('home');

//route register a lecturer
Route::get('/register/lecturer/{token}', [LecturerRegistrationController::class, 'showRegistrationForm'])
    ->name('lecturer.register.form');
Route::post('/register/lecturer/{token}', [LecturerRegistrationController::class, 'completeRegistration'])
    ->name('lecturer.register.complete');

//route register a student
Route::get('/register/student/{token}', [StudentRegistrationController::class, 'showRegistrationForm'])
    ->name('student.register.form');
Route::post('/register/student/{token}', [StudentRegistrationController::class, 'completeRegistration'])
    ->name('student.register.complete');

// route for preview a pdf
Route::get('/dev/evaluation/preview',[EvaluationReportController::class, 'preview'])->name('evaluation.preview');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        } elseif ($user->role === 'lecturer') {
            return redirect()->route('lecturer.dashboard');
        } elseif ($user->role === 'student') {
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

    Route::get('/admin/dashboard',AdminDashboard::class)->name('admin.dashboard');

    // Route List for Subject Topic
    Route::get('/admin/subject/Subjectlist', Subjectlist::class)->name('admin.subject.Subjectlist');
    Route::get('/admin/subject/Addsubject', Addsubject::class)->name('admin.subject.Addsubject');
    Route::get('/admin/subject/editsubject/{subject_id}', Editsubject::class)->name('admin.subject.Editsubject');

    // Route List for Course Topic
    Route::get('/admin/course/courselist', CourseList::class)->name('admin.Course.Courselist');
    Route::get('/admin/course/addcourse', AddCourse::class)->name('admin.Course.Addcourse');
    Route::get('/admin/course/editcourse/{courses_id}', EditCourse::class)->name('admin.Course.Editcourse');

    // Route List for Lecture Topic
    Route::get('/admin/lecturer/lecturerlist',LecturerList::class)->name('admin.Lecturer.Lecturerlist');
    Route::get('/admin/lecturer/addlecturer', AddLecturer::class)->name('admin.Lecturer.Addlecturer');
    Route::get('/admin/lecturer/editlecturer/{lecturer_id}', EditLecturer::class)->name('admin.Lecturer.Editlecturer');

    // Route List for Faculty Topic
    Route::get('/admin/faculty/facultylist',FacultyList::class)->name('admin.Faculty.Facultylist');
    Route::get('/admin/faculty/addfaculty', AddFaculty::class)->name('admin.Faculty.Addfaculty');
    Route::get('/admin/faculty/editfaculty/{faculty_id}', EditFaculty::class)->name('admin.Faculty.Editfaculty');

    // Route List for Student Topic
    Route::get('/admin/student/studentlist',Studentlist::class)->name('admin.student.studentlist');
    Route::get('/admin/student/addstudent', AddStudent::class)->name('admin.student.addstudent');
    Route::get('/admin/student/editstudent/{student_id}', EditStudent::class)->name('admin.student.editstudent');

    // Route List for Semester Topic
    Route::get('/admin/semester/semesterlist',SemesterList::class)->name('admin.semester.semesterlist');
    Route::get('/admin/semester/addsemester',AddSemester::class)->name('admin.semester.addsemester');
    Route::get('/admin/semester/{semester_id}/edit', EditSemester::class)->name('admin.semester.editsemester');

    // Route List for Report Topic
    Route::get('/admin/report/reportlist',ReportList::class)->name('admin.report.reportlist');
    Route::get('/admin/report/viewreport/{lecturer_id}/{subject_id}/{semester_id}',ViewReport::class)->name('admin.report.viewreport');

});

Route::middleware(['auth','lecturer'])->group(function(){

    Route::get('/lecturer/dashboard',LecturerDashboard::class)->name('lecturer.dashboard');
    Route::get('/lecturer/teaching-assignment',TeachingAssignment::class)->name('lecturer.teaching-assignment');
    Route::get('/lecturer/subjectscore/{subject_id}/{semester_id}',Subjectscore::class)->name('lecturer.subjectscore');
    Route::get('/lecturer/add-student/{subject_id?}/{semester_id?}', AddStudentToSubject::class)
    ->name('lecturer.add-student');
});

Route::middleware(['auth','student'])->group(function(){

    Route::get('/student/dashboard',Studentdashboard::class)->name('student.dashboard');
    Route::get('/student/evaluatelist',Evaluatelist::class)->name('student.evaluatelist');
    Route::get('/student/addevaluation/{subject_id}/{semester_id}/{lecturer_id}', AddEvaluation::class)
    ->name('student.addevaluation');
});


require __DIR__.'/auth.php';
