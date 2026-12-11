<?php

namespace App\Http\Controllers;

use App\Services\AvdManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DevicesController extends Controller
{
    protected AvdManager $avd;

    public function __construct(AvdManager $avd)
    {
        $this->avd = $avd;
    }

    public function index(): JsonResponse
    {
        return response()->json($this->avd->listDevices());
    }

    public function configs(): JsonResponse
    {
        return response()->json($this->avd->listAvdConfigs());
    }

    public function snapshots(): JsonResponse
    {
        return response()->json($this->avd->listSnapshotsAndApks());
    }

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'config' => 'required|string',
            'name' => 'sometimes|nullable|string|max:64',
        ]);

        try {
            $result = $this->avd->createAvdFromConfig($validated['config'], $validated['name'] ?? null);

            return response()->json([
                'success' => true,
                'avd' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function doctor(): JsonResponse
    {
        return response()->json($this->avd->doctor());
    }

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'headless' => 'sometimes|boolean',
            'gpu' => 'sometimes|string',
            'ram' => 'sometimes|integer|min:512|max:16384',
            'snapshot' => 'sometimes|nullable|string',
            'wipe' => 'sometimes|boolean',
        ]);

        $opts = [
            'headless' => $validated['headless'] ?? false,
            'gpu' => $validated['gpu'] ?? 'host',
            'ram' => $validated['ram'] ?? 2048,
            'snapshot' => $validated['snapshot'] ?? null,
            'wipe_data' => $validated['wipe'] ?? false,
        ];

        try {
            $process = $this->avd->startAvd($validated['name'], $opts);

            return response()->json([
                'success' => true,
                'message' => 'AVD started: ' . $validated['name'],
                'pid' => $process->getPid(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function stop(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial' => 'required|string',
        ]);

        try {
            $stopped = $this->avd->stopAvd($validated['serial']);

            return response()->json([
                'success' => $stopped,
                'message' => $stopped
                    ? 'Stop signal sent to ' . $validated['serial']
                    : 'Failed to stop ' . $validated['serial'],
            ], $stopped ? 200 : 500);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function install(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial' => 'required|string',
            'apkPath' => 'required|string',
            'package' => 'required|string',
        ]);

        try {
            $process = $this->avd->installAndLaunch(
                $validated['serial'],
                $validated['apkPath'],
                $validated['package']
            );

            return response()->json([
                'success' => true,
                'message' => 'APK installed and launched',
                'pid' => $process->getPid(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function logs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial' => 'required|string',
            'lines' => 'sometimes|integer|min:10|max:2000',
            'filter' => 'sometimes|nullable|string|max:100',
        ]);

        try {
            $logs = $this->avd->streamLogs(
                $validated['serial'],
                (int) ($validated['lines'] ?? 200),
                $validated['filter'] ?? null
            );

            return response()->json([
                'success' => true,
                'serial' => $validated['serial'],
                'logs' => $logs,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function geo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'serial' => 'required|string',
            'latitude' => 'required|numeric|min:-90|max:90',
            'longitude' => 'required|numeric|min:-180|max:180',
        ]);

        try {
            $ok = $this->avd->setEmulatorLocation(
                $validated['serial'],
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );

            return response()->json([
                'success' => $ok,
                'serial' => $validated['serial'],
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
                'message' => $ok ? 'Emulator location updated via adb emu geo fix' : 'Failed to update emulator location',
            ], $ok ? 200 : 500);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
