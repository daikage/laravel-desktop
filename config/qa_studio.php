<?php

return [

    /*
    |--------------------------------------------------------------------------
    | QA Studio Binary & Runtime Paths
    |--------------------------------------------------------------------------
    */

    'android_home' => env('ANDROID_HOME', env('ANDROID_SDK_ROOT')),
    'php' => env('QA_PHP_PATH', PHP_BINARY ?: 'php'),
    'node' => env('QA_NODE_PATH', 'node'),
    'adb' => env('QA_ADB_PATH', 'adb'),
    'emulator' => env('QA_EMULATOR_PATH', 'emulator'),
    'ffmpeg' => env('QA_FFMPEG_PATH', env('FFMPEG_BINARY', 'ffmpeg')),

    /*
    |--------------------------------------------------------------------------
    | Virtual Device Paths (../virtual-device/)
    |--------------------------------------------------------------------------
    */

    'virtual_device_path' => base_path('../virtual-device'),
    'avd_configs' => base_path('../virtual-device/avd-configs'),
    'avd_scripts' => base_path('../virtual-device/scripts'),
    'avd_snapshots' => base_path('../virtual-device/snapshots'),
    'avd_helper_script' => env('AVD_HELPER_SCRIPT', base_path('../virtual-device/scripts/avd-helper.ps1')),

    /*
    |--------------------------------------------------------------------------
    | Storage Paths
    |--------------------------------------------------------------------------
    */

    'qa_fixtures_path' => storage_path('app/qa-fixtures'),
    'video_renders_path' => storage_path('app/renders'),
    'video_uploads_path' => storage_path('app/video-uploads'),

    /*
    |--------------------------------------------------------------------------
    | Risk Scoring & Liveness Settings
    |--------------------------------------------------------------------------
    */

    'risk_score_threshold_review' => (int) env('QA_RISK_REVIEW_THRESHOLD', 40),
    'risk_score_threshold_reject' => (int) env('QA_RISK_REJECT_THRESHOLD', 70),
    'liveness_min_response_ms' => (int) env('QA_LIVENESS_MIN_RESPONSE_MS', 180),
    'max_submissions_per_device_per_hour' => (int) env('QA_MAX_SUBMISSIONS_PER_DEVICE_PER_HOUR', 100),

];
