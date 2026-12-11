<?php

use App\Http\Controllers\DevicesController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [VerificationController::class, 'health']);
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

// Video Builder
Route::post('/video/upload', [VideoController::class, 'upload']);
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
