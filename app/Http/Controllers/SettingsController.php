<?php

namespace App\Http\Controllers;

use App\Services\AvdManager;
use App\Services\MediaVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class SettingsController extends Controller
{
    protected AvdManager $avd;
    protected MediaVideoService $video;

    public function __construct(AvdManager $avd, MediaVideoService $video)
    {
        $this->avd = $avd;
        $this->video = $video;
    }

    public function index(): JsonResponse
    {
        $settings = [
            'adb' => config('qa_studio.adb', 'adb'),
            'emulator' => config('qa_studio.emulator', 'emulator'),
            'ffmpeg' => config('qa_studio.ffmpeg', 'ffmpeg'),
            'android_home' => config('qa_studio.android_home') ?? '',
            'node' => config('qa_studio.node', 'node'),
            'php' => config('qa_studio.php', PHP_BINARY ?: 'php'),
        ];

        if (Schema::hasTable('qa_studio_settings')) {
            $rows = DB::table('qa_studio_settings')->pluck('value', 'key');
            foreach ($rows as $key => $value) {
                if (array_key_exists($key, $settings) && $value !== null && $value !== '') {
                    $settings[$key] = $value;
                }
            }
        }

        return response()->json($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'adb' => 'sometimes|string|max:500',
            'emulator' => 'sometimes|string|max:500',
            'ffmpeg' => 'sometimes|string|max:500',
            'android_home' => 'sometimes|nullable|string|max:500',
            'node' => 'sometimes|string|max:500',
        ]);

        if (Schema::hasTable('qa_studio_settings')) {
            foreach ($validated as $key => $value) {
                DB::table('qa_studio_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $value, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Settings saved.',
            'settings' => $validated,
        ]);
    }

    public function doctor(): JsonResponse
    {
        $adbResult = $this->avd->doctor();
        $ffmpegResult = $this->video->doctor();
        $nodeCheck = $this->checkNode();

        return response()->json([
            'php' => [
                'ok' => true,
                'version' => phpversion(),
                'path' => PHP_BINARY ?: 'php',
                'gd_loaded' => extension_loaded('gd'),
                'sqlite_loaded' => extension_loaded('pdo_sqlite'),
            ],
            'node' => $nodeCheck,
            'adb' => [
                'ok' => $adbResult['adb_ok'] ?? false,
                'version' => null,
                'path' => $adbResult['adb_path'] ?? null,
            ],
            'emulator' => [
                'ok' => $adbResult['emulator_ok'] ?? false,
                'version' => null,
                'path' => $adbResult['emulator_path'] ?? null,
            ],
            'ffmpeg' => [
                'ok' => $ffmpegResult['ffmpeg_ok'] ?? false,
                'version' => $ffmpegResult['ffmpeg_version'] ?? null,
                'path' => $ffmpegResult['ffmpeg_path'] ?? null,
            ],
            'android_home' => [
                'ok' => !empty($adbResult['android_home']),
                'path' => $adbResult['android_home'] ?? null,
            ],
        ]);
    }

    protected function checkNode(): array
    {
        $nodePath = config('qa_studio.node', 'node');

        try {
            $process = new Process([$nodePath, '--version']);
            $process->run();

            return [
                'ok' => $process->isSuccessful(),
                'version' => $process->isSuccessful() ? trim($process->getOutput()) : null,
                'path' => $nodePath,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'version' => null,
                'path' => $nodePath,
            ];
        }
    }
}
