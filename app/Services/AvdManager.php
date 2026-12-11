<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class AvdManager
{
    protected string $adbPath;
    protected string $emulatorPath;
    protected ?string $androidHome;
    protected string $avdConfigsPath;
    protected string $avdScriptsPath;
    protected string $avdSnapshotsPath;

    public function __construct()
    {
        $config = config('qa_studio');
        $this->androidHome = $this->resolveAndroidHome($config['android_home'] ?? null);
        $this->adbPath = $this->resolveBinary(
            $config['adb'] ?? 'adb',
            ['platform-tools/adb.exe', 'platform-tools/adb']
        );
        $this->emulatorPath = $this->resolveBinary(
            $config['emulator'] ?? 'emulator',
            ['emulator/emulator.exe', 'emulator/emulator']
        );
        $this->avdConfigsPath = $config['avd_configs'] ?? base_path('../virtual-device/avd-configs');
        $this->avdScriptsPath = $config['avd_scripts'] ?? base_path('../virtual-device/scripts');
        $this->avdSnapshotsPath = $config['avd_snapshots'] ?? base_path('../virtual-device/snapshots');
    }

    public function doctor(): array
    {
        return [
            'adb_ok' => $this->checkAdb(),
            'emulator_ok' => $this->checkEmulator(),
            'android_home' => $this->androidHome,
            'adb_path' => $this->adbPath,
            'emulator_path' => $this->emulatorPath,
            'avd_configs_count' => count($this->listAvdConfigs()),
        ];
    }

    public function listDevices(): array
    {
        $avds = $this->listAvds();
        $adbDevices = $this->parseAdbDevices();

        $result = [];
        $matchedSerials = [];

        foreach ($avds as $avdName) {
            $matched = null;
            foreach ($adbDevices as $adbDevice) {
                $runningAvd = $adbDevice['avd_name'] ?? $adbDevice['name'];
                if ($runningAvd === $avdName || ($runningAvd && str_contains($runningAvd, $avdName))) {
                    $matched = $adbDevice;
                    $matchedSerials[] = $adbDevice['serial'];
                    break;
                }
            }

            $result[] = [
                'name' => $avdName,
                'status' => $matched ? $matched['status'] : 'offline',
                'serial' => $matched['serial'] ?? null,
                'model' => $matched['model'] ?? null,
                'transport_id' => $matched['transport_id'] ?? null,
            ];
        }

        // Include any connected devices/emulators not matched to a listed AVD
        foreach ($adbDevices as $adbDevice) {
            if (!in_array($adbDevice['serial'], $matchedSerials, true)) {
                $result[] = [
                    'name' => $adbDevice['avd_name'] ?? $adbDevice['name'] ?? $adbDevice['serial'],
                    'status' => $adbDevice['status'],
                    'serial' => $adbDevice['serial'],
                    'model' => $adbDevice['model'],
                    'transport_id' => $adbDevice['transport_id'],
                ];
            }
        }

        return $result;
    }

    public function listAvdConfigs(): array
    {
        if (!is_dir($this->avdConfigsPath)) {
            return [];
        }

        $configs = [];
        foreach (scandir($this->avdConfigsPath) as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            if (preg_match('/\.(json|ini)$/i', $file)) {
                $configs[] = $file;
            }
        }

        sort($configs);

        return $configs;
    }

    public function listSnapshotsAndApks(): array
    {
        if (!is_dir($this->avdSnapshotsPath)) {
            return ['apks' => [], 'snapshots' => []];
        }

        $apks = [];
        $snapshots = [];

        foreach (scandir($this->avdSnapshotsPath) as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === '.gitkeep') {
                continue;
            }

            $fullPath = $this->avdSnapshotsPath . DIRECTORY_SEPARATOR . $entry;
            if (is_file($fullPath) && str_ends_with(strtolower($entry), '.apk')) {
                $apks[] = ['name' => $entry, 'path' => $fullPath];
            } else {
                $snapshots[] = ['name' => $entry, 'path' => $fullPath];
            }
        }

        return ['apks' => $apks, 'snapshots' => $snapshots];
    }

    public function createAvdFromConfig(string $configFile, ?string $customName = null): array
    {
        $safeFile = basename($configFile);
        $fullPath = $this->avdConfigsPath . DIRECTORY_SEPARATOR . $safeFile;

        if (!is_file($fullPath)) {
            throw new \InvalidArgumentException("AVD config not found: {$safeFile}");
        }

        $avdManager = $this->resolveBinary(
            'avdmanager',
            ['cmdline-tools/latest/bin/avdmanager.bat', 'cmdline-tools/latest/bin/avdmanager', 'tools/bin/avdmanager.bat']
        );

        if (str_ends_with(strtolower($safeFile), '.json')) {
            $cfg = json_decode((string) file_get_contents($fullPath), true) ?: [];
            $name = $customName ?: ($cfg['name'] ?? pathinfo($safeFile, PATHINFO_FILENAME));
            $api = $cfg['api_level'] ?? 35;
            $tag = $cfg['tag'] ?? 'google_apis';
            $abi = $cfg['abi'] ?? 'x86_64';
            $device = $cfg['device'] ?? 'pixel_7';
        } else {
            $name = $customName ?: pathinfo($safeFile, PATHINFO_FILENAME);
            $api = 34;
            $tag = 'google_apis';
            $abi = 'x86_64';
            $device = 'pixel_7';
        }

        $package = "system-images;android-{$api};{$tag};{$abi}";
        $process = new Process([$avdManager, 'create', 'avd', '-n', $name, '-k', $package, '-d', $device, '--force']);
        $process->setInput("no\n");
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return [
            'name' => $name,
            'package' => $package,
            'device' => $device,
            'output' => $process->getOutput(),
        ];
    }

    public function startAvd(string $name, array $opts = []): Process
    {
        $args = ['-avd', $name];

        if (!empty($opts['headless']) && $opts['headless'] === true) {
            $args[] = '-no-window';
        }

        if (!empty($opts['gpu'])) {
            $args[] = '-gpu';
            $args[] = (string) $opts['gpu'];
        }

        if (!empty($opts['ram'])) {
            $args[] = '-memory';
            $args[] = (string) $opts['ram'];
        }

        if (!empty($opts['snapshot'])) {
            $args[] = '-snapshot';
            $args[] = (string) $opts['snapshot'];
        }

        if (!empty($opts['wipe_data']) && $opts['wipe_data'] === true) {
            $args[] = '-wipe-data';
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $escapedArgs = implode(' ', array_map('escapeshellarg', $args));
            $cmd = sprintf('start "" /B %s %s', escapeshellarg($this->emulatorPath), $escapedArgs);
            $process = Process::fromShellCommandline($cmd);
            $process->disableOutput();
            $process->start();
        } else {
            $process = new Process(array_merge([$this->emulatorPath], $args));
            $process->disableOutput();
            $process->start();
        }

        Log::info('Started AVD', ['name' => $name, 'opts' => $opts]);

        return $process;
    }

    public function stopAvd(string $serial): bool
    {
        $process = new Process([$this->adbPath, '-s', $serial, 'emu', 'kill']);
        $process->run();

        Log::info('Stopped AVD', ['serial' => $serial, 'success' => $process->isSuccessful()]);

        return $process->isSuccessful();
    }

    public function setEmulatorLocation(string $serial, float $latitude, float $longitude): bool
    {
        // Official Android Emulator console command: `adb -s <serial> emu geo fix <longitude> <latitude>`
        $process = new Process([
            $this->adbPath,
            '-s',
            $serial,
            'emu',
            'geo',
            'fix',
            (string) $longitude,
            (string) $latitude,
        ]);
        $process->run();

        Log::info('Updated AVD mock geo location', [
            'serial' => $serial,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'success' => $process->isSuccessful(),
        ]);

        return $process->isSuccessful();
    }

    public function installAndLaunch(string $serial, string $apkPath, string $package): Process
    {
        if (!file_exists($apkPath)) {
            throw new \InvalidArgumentException("APK file not found: {$apkPath}");
        }

        $installProcess = new Process([$this->adbPath, '-s', $serial, 'install', '-r', $apkPath]);
        $installProcess->setTimeout(120);
        $installProcess->run();

        if (!$installProcess->isSuccessful()) {
            throw new ProcessFailedException($installProcess);
        }

        $launchProcess = new Process([$this->adbPath, '-s', $serial, 'shell', 'am', 'start', '-n', $package]);
        $launchProcess->run();

        Log::info('Installed and launched APK', [
            'serial' => $serial,
            'apk' => $apkPath,
            'package' => $package,
        ]);

        return $launchProcess;
    }

    public function streamLogs(string $serial, int $lines = 200, ?string $filter = null): string
    {
        $command = [$this->adbPath, '-s', $serial, 'logcat', '-d', '-t', (string) max(10, min($lines, 2000))];

        if ($filter) {
            $command[] = $filter . ':V';
            $command[] = '*:S';
        }

        $process = new Process($command);
        $process->setTimeout(15);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return $process->getOutput();
    }

    public function listAvds(): array
    {
        if (!$this->checkEmulator()) {
            return [];
        }

        $process = new Process([$this->emulatorPath, '-list-avds']);
        $process->run();

        $lines = array_filter(array_map('trim', explode("\n", $process->getOutput())));

        return array_values($lines);
    }

    protected function parseAdbDevices(): array
    {
        if (!$this->checkAdb()) {
            return [];
        }

        $process = new Process([$this->adbPath, 'devices', '-l']);
        $process->run();

        $output = $process->getOutput();
        $lines = array_filter(array_map('trim', explode("\n", $output)));

        $devices = [];
        array_shift($lines);

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $parts = preg_split('/\s+/', $line);
            $serial = $parts[0] ?? null;
            $status = $parts[1] ?? 'unknown';

            $device = [
                'serial' => $serial,
                'status' => $status,
                'name' => null,
                'avd_name' => null,
                'model' => null,
                'transport_id' => null,
            ];

            foreach ($parts as $part) {
                if (str_starts_with($part, 'model:')) {
                    $device['model'] = substr($part, 6);
                } elseif (str_starts_with($part, 'transport_id:')) {
                    $device['transport_id'] = substr($part, 13);
                } elseif (str_starts_with($part, 'product:')) {
                    $device['name'] = substr($part, 8);
                } elseif (str_starts_with($part, 'device:')) {
                    $device['name'] = substr($part, 7);
                }
            }

            if ($serial && str_starts_with($serial, 'emulator-') && $status === 'device') {
                $avdProcess = new Process([$this->adbPath, '-s', $serial, 'emu', 'avd', 'name']);
                $avdProcess->run();
                if ($avdProcess->isSuccessful()) {
                    $avdLines = array_values(array_filter(array_map('trim', explode("\n", $avdProcess->getOutput()))));
                    if (!empty($avdLines) && $avdLines[0] !== 'OK') {
                        $device['avd_name'] = $avdLines[0];
                    }
                }
            }

            $devices[] = $device;
        }

        return $devices;
    }

    protected function resolveAndroidHome(?string $configured): ?string
    {
        $candidates = array_filter([
            $configured,
            getenv('ANDROID_HOME') ?: null,
            getenv('ANDROID_SDK_ROOT') ?: null,
            PHP_OS_FAMILY === 'Windows' && getenv('LOCALAPPDATA')
                ? getenv('LOCALAPPDATA') . DIRECTORY_SEPARATOR . 'Android' . DIRECTORY_SEPARATOR . 'Sdk'
                : null,
        ]);

        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function resolveBinary(string $configured, array $sdkRelativeCandidates): string
    {
        $isDefaultName = in_array($configured, ['adb', 'adb.exe', 'emulator', 'emulator.exe'], true);
        if (!$isDefaultName && file_exists($configured)) {
            return $configured;
        }

        if ($this->androidHome) {
            foreach ($sdkRelativeCandidates as $relative) {
                $fullPath = $this->androidHome . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                if (file_exists($fullPath)) {
                    return $fullPath;
                }
            }
        }

        return $configured;
    }

    protected function checkAdb(): bool
    {
        try {
            $process = new Process([$this->adbPath, 'version']);
            $process->run();

            return $process->isSuccessful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function checkEmulator(): bool
    {
        try {
            $process = new Process([$this->emulatorPath, '-list-avds']);
            $process->run();

            return $process->isSuccessful();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
