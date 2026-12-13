
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('students.index');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/students/{student}/delete-confirmation', [StudentController::class, 'deleteConfirmation'])
        ->name('students.delete-confirmation');
    Route::get('/courses/{course}/delete-confirmation', [CourseController::class, 'deleteConfirmation'])
        ->name('courses.delete-confirmation');
    Route::resource('students', StudentController::class);
    Route::resource('courses', CourseController::class);
});
