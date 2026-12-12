<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DevicesController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\KycController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

// Public health
Route::get('/health', [VerificationController::class, 'health']);

// ===== Authentication (mobile + admin) =====
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])->middleware('auth:sanctum');
});

// ===== Identity Verification (Sumsub) =====
Route::middleware('auth:sanctum')->prefix('kyc')->group(function () {
    Route::post('/session', [KycController::class, 'session']);
    Route::get('/status', [KycController::class, 'status']);
});

// Sumsub webhook (provider -> backend, no session auth; HMAC-SHA256 verified)
Route::post('/kyc/webhook', [KycController::class, 'webhook']);

// ===== AI Image-to-Video Studio =====
Route::get('/video/source/{filename}', [VideoController::class, 'serveSource']);
Route::middleware('auth:sanctum')->prefix('video')->group(function () {
    Route::post('/upload', [VideoController::class, 'upload']);
    Route::post('/jobs', [VideoController::class, 'createJob']);
    Route::get('/jobs', [VideoController::class, 'index']);
    Route::get('/jobs/{id}', [VideoController::class, 'show']);
    Route::get('/gallery', [VideoController::class, 'gallery']);
});

// ===== Admin (sanctum + admin role) =====
Route::middleware(['auth:sanctum', 'ensure.admin'])->prefix('admin')->group(function () {
    Route::get('/users', [AdminController::class, 'users']);
    Route::get('/verifications', [AdminController::class, 'verifications']);
    Route::get('/video-jobs', [AdminController::class, 'videoJobs']);
    Route::get('/activity', [AdminController::class, 'activity']);
    Route::get('/stats', [AdminController::class, 'stats']);
});

// ===== Desktop Workbench & QA Tooling Routes =====
Route::post('/liveness/challenge', [VerificationController::class, 'livenessChallenge']);
Route::post('/verify/submit', [VerificationController::class, 'verifySubmit']);
Route::get('/sessions', [VerificationController::class, 'sessions']);

// Devices (AVD Manager)
Route::get('/devices', [DevicesController::class, 'index']);
Route::get('/devices/configs', [DevicesController::class, 'configs']);
Route::get('/devices/snapshots', [DevicesController::class, 'snapshots']);
Route::post('/devices/create', [DevicesController::class, 'create']);
Route::match(['get', 'post'], '/devices/doctor', [DevicesController::class, 'doctor']);
Route::post('/devices/start', [DevicesController::class, 'start']);
Route::post('/devices/stop', [DevicesController::class, 'stop']);
Route::post('/devices/geo', [DevicesController::class, 'geo']);
Route::post('/devices/install', [DevicesController::class, 'install']);
Route::post('/devices/logs', [DevicesController::class, 'logs']);

// Local FFmpeg Video Builder
Route::post('/video/upload-batch', [VideoController::class, 'uploadBatch']);
Route::post('/video/upload-audio', [VideoController::class, 'uploadAudio']);
Route::post('/video/render', [VideoController::class, 'render']);
Route::get('/video/status/{renderId}', [VideoController::class, 'status']);
Route::get('/video/history', [VideoController::class, 'history']);
Route::get('/video/doctor', [VideoController::class, 'doctor']);
Route::get('/video/renders', [VideoController::class, 'renders']);
Route::get('/video/download/{filename}', [VideoController::class, 'download']);
Route::get('/video/preview/{filename}', [VideoController::class, 'preview']);

// QA Fixtures (IDs, Driver's Licenses & Generic QA Documents — Non-Country)
Route::get('/fixtures/templates', [FixtureController::class, 'templates']);
Route::post('/fixtures/generate', [FixtureController::class, 'generate']);
Route::get('/fixtures', [FixtureController::class, 'index']);
Route::get('/fixtures/download/{filename}', [FixtureController::class, 'download']);
Route::delete('/fixtures/{filename}', [FixtureController::class, 'destroy']);

// Settings
Route::get('/settings', [SettingsController::class, 'index']);
Route::post('/settings', [SettingsController::class, 'update']);
Route::get('/settings/doctor', [SettingsController::class, 'doctor']);
