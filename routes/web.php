<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return Inertia::render('Welcome', [
        "appVersionNumber" => config("app.version"),
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


require __DIR__ . '/auth.php';

/*
|--------------------------------------------------------------------------
| Student area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [ProblemController::class, 'dashboard'])->name('dashboard');   // role-aware home
    Route::get('/progress', [ProgressController::class, 'index'])->name('progress')->middleware('role:student');
    Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show');

    Route::post('/problems/{problem}/run', [SubmissionController::class, 'run'])->name('problems.run')
        ->middleware('throttle:judge-run');
    Route::get('/problems/{problem}/run/{runId}', [SubmissionController::class, 'runStatus'])->name('problems.run.status');
    Route::post('/problems/{problem}/submit', [SubmissionController::class, 'submit'])->name('problems.submit')
        ->middleware('throttle:judge-submit');
    Route::get('/problems/{problem}/submissions', [SubmissionController::class, 'index'])->name('problems.submissions');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
});

/*
|--------------------------------------------------------------------------
| Faculty area (admins may also open these)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:faculty,admin'])->prefix('faculty')->name('faculty.')->group(function () {
    Route::get('/', [FacultyController::class, 'home'])->name('home');
    Route::get('/courses/{course}', [FacultyController::class, 'course'])->name('course');
    Route::get('/courses/{course}/report', [FacultyController::class, 'report'])->name('report');
});

/*
|--------------------------------------------------------------------------
| Admin area
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('students', [Admin\StudentController::class, 'index'])->name('students.index');
    Route::post('students/import', [Admin\StudentController::class, 'import'])->name('students.import');
    Route::post('students', [Admin\StudentController::class, 'store'])->name('students.store');
    Route::get('students/{user}', [Admin\StudentController::class, 'show'])->name('students.show')->whereNumber('user');
    Route::put('students/{user}', [Admin\StudentController::class, 'update'])->name('students.update')->whereNumber('user');
    Route::delete('students/{user}', [Admin\StudentController::class, 'destroy'])->name('students.destroy')->whereNumber('user');
    Route::post('accounts/{user}/reset-password', [Admin\AccountController::class, 'resetPassword'])->name('accounts.reset')->whereNumber('user');
    Route::get('students/template', [Admin\StudentController::class, 'template'])->name('students.template');
    Route::get('faculty', [Admin\FacultyController::class, 'index'])->name('faculty.index');
    Route::post('faculty/import', [Admin\FacultyController::class, 'import'])->name('faculty.import');
    Route::get('faculty/template', [Admin\FacultyController::class, 'template'])->name('faculty.template');
    Route::post('faculty', [Admin\FacultyController::class, 'store'])->name('faculty.store');
    Route::get('faculty/{user}', [Admin\FacultyController::class, 'show'])->name('faculty.show')->whereNumber('user');
    Route::put('faculty/{user}', [Admin\FacultyController::class, 'update'])->name('faculty.update')->whereNumber('user');
    Route::delete('faculty/{user}', [Admin\FacultyController::class, 'destroy'])->name('faculty.destroy');

    Route::resource('courses', Admin\CourseController::class)->except(['create', 'edit']);
    Route::post('courses/{course}/students', [Admin\CourseController::class, 'addStudents'])->name('courses.students.add');
    Route::delete('courses/{course}/students/{user}', [Admin\CourseController::class, 'removeStudent'])->name('courses.students.remove');
    Route::post('courses/{course}/topics', [Admin\CourseController::class, 'storeTopic'])->name('courses.topics.store');
    Route::delete('topics/{topic}', [Admin\CourseController::class, 'destroyTopic'])->name('topics.destroy');

    Route::resource('problems', Admin\ProblemController::class)->except(['show']);
    Route::get('testcases/template', [Admin\TestcaseController::class, 'template'])->name('testcases.template');
    Route::get('problems/{problem}/testcases', [Admin\TestcaseController::class, 'index'])->name('problems.testcases');
    Route::post('problems/{problem}/testcases', [Admin\TestcaseController::class, 'import'])->name('problems.testcases.import');
    Route::get('problems/{problem}/testcases.csv', [Admin\TestcaseController::class, 'export'])->name('problems.testcases.export');
    Route::delete('problems/{problem}/testcases/{testcase}', [Admin\TestcaseController::class, 'destroy'])->name('problems.testcases.destroy');
});
