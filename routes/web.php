<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

// Public auth routes
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login']);
Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');

// Protected dashboard (admin interface)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::middleware('ensure.admin')->prefix('admin-api')->group(function () {
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/verifications', [AdminController::class, 'verifications']);
        Route::get('/video-jobs', [AdminController::class, 'videoJobs']);
        Route::get('/activity', [AdminController::class, 'activity']);
        Route::get('/stats', [AdminController::class, 'stats']);
    });
});
