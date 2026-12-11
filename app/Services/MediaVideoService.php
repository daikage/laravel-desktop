<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class MediaVideoService
{
    protected string $ffmpegPath;
    protected string $rendersPath;

    public function __construct()
    {
        $this->ffmpegPath = config('qa_studio.ffmpeg', 'ffmpeg');
        $this->rendersPath = config('qa_studio.video_renders_path', storage_path('app/renders'));
    }

    public function createSlideshow(
        array $imagePaths,
        ?string $outputName = null,
        string $resolution = '1280x720',
        float $durationPerImage = 5.0,
        string $transition = 'fade',
        ?string $audioPath = null,
        ?callable $progressCallback = null,
        string $mode = 'slideshow',
        array $transforms = []
    ): array {
        extract($transforms, EXTR_OVERWRITE);
        $transform = [
            'zoom' => 1.0,
            'pan_x' => 0.0,
            'pan_y' => 0.0,
            'rotation_deg' => 0.0,
            'mirror_x' => false,
        ] + $transforms;
        $this->validateImages($imagePaths);
        $this->ensureRendersDirectory();

        $outputName = $outputName ?: uniqid('render_', true) . '.mp4';
        if (!str_ends_with(strtolower($outputName), '.mp4')) {
            $outputName .= '.mp4';
        }

        $outputPath = $this->rendersPath . DIRECTORY_SEPARATOR . basename($outputName);
        $stagingDir = $this->rendersPath . DIRECTORY_SEPARATOR . 'staging_' . uniqid('', true);

        @mkdir($stagingDir, 0755, true);

        try {
            $normalizedImages = $this->normalizeImages($imagePaths, $stagingDir, $resolution);
            $totalDuration = max(1.0, count($normalizedImages) * $durationPerImage);

            if ($mode === 'ken_burns') {
                $command = $this->buildKenBurnsCommand(
                    $normalizedImages,
                    $outputPath,
                    $resolution,
                    $durationPerImage,
                    $audioPath
                );
            } elseif ($transition !== 'none' && count($normalizedImages) > 1) {
                $command = $this->buildXfadeCommand(
                    $normalizedImages,
                    $outputPath,
                    $durationPerImage,
                    $transition,
                    $audioPath,
                    $transform
                );
            } else {
                $concatFile = $this->buildConcatFile($normalizedImages, $stagingDir, $durationPerImage);
                $transformFilter = $this->buildTransformFilter($transform, $resolutionWidth ?? 1280, $resolutionHeight ?? 720, $durationPerImage);
                $command = $this->buildConcatCommand($concatFile, $outputPath, $audioPath, $transformFilter);
            }

            $process = new Process($command);
            $process->setTimeout(3600);

            $process->mustRun(function ($type, $buffer) use ($progressCallback, $totalDuration) {
                if ($progressCallback) {
                    $this->parseProgress($buffer, $totalDuration, $progressCallback);
                }
            });

            Log::info('Video render completed', ['output' => $outputPath]);

            return [
                'success' => true,
                'output_path' => $outputPath,
                'output_name' => basename($outputPath),
                'duration' => $totalDuration,
                'resolution' => $resolution,
                'mode' => $mode,
            ];
        } catch (ProcessFailedException $e) {
            Log::error('Video render failed', [
                'error' => $e->getMessage(),
                'stderr' => $e->getProcess()->getErrorOutput(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'output' => $e->getProcess()->getErrorOutput(),
            ];
        } finally {
            $this->cleanupDirectory($stagingDir);
        }
    }

    protected function validateImages(array $imagePaths): void
    {
        if (empty($imagePaths)) {
            throw new \InvalidArgumentException('At least one image is required.');
        }

        $allowedExtensions = ['png', 'jpg', 'jpeg', 'webp'];

        foreach ($imagePaths as $path) {
            if (!is_string($path) || !file_exists($path)) {
                throw new \InvalidArgumentException("Image not found: {$path}");
            }

            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions, true)) {
                throw new \InvalidArgumentException("Unsupported image format: {$ext}");
            }
        }
    }

    protected function ensureRendersDirectory(): void
    {
        if (!is_dir($this->rendersPath)) {
            @mkdir($this->rendersPath, 0755, true);
        }
    }

    protected function parseResolution(string $resolution): array
    {
        if (!preg_match('/^(\d+)x(\d+)$/', $resolution, $m)) {
            return [1280, 720];
        }

        return [(int) $m[1], (int) $m[2]];
    }

    protected function normalizeImages(array $imagePaths, string $stagingDir, string $resolution): array
    {
        $normalized = [];
        [$width, $height] = $this->parseResolution($resolution);

        foreach ($imagePaths as $index => $path) {
            $outputPath = $stagingDir . DIRECTORY_SEPARATOR . "frame_{$index}.png";

            $command = [
                $this->ffmpegPath, '-y',
                '-i', $path,
                '-vf', sprintf(
                    'scale=%d:%d:force_original_aspect_ratio=decrease,pad=%d:%d:(ow-iw)/2:(oh-ih)/2:color=black,setsar=1',
                    $width,
                    $height,
                    $width,
                    $height
                ),
                $outputPath,
            ];

            $process = new Process($command);
            $process->setTimeout(120);
            $process->mustRun();

            $normalized[] = $outputPath;
        }

        return $normalized;
    }

    protected function buildConcatFile(array $imagePaths, string $stagingDir, float $durationPerImage): string
    {
        $concatFile = $stagingDir . DIRECTORY_SEPARATOR . 'concat.txt';
        $lines = [];

        foreach ($imagePaths as $imagePath) {
            $safePath = str_replace(['\\', "'"], ['/', "\\'"], $imagePath);
            $lines[] = "file '{$safePath}'";
            $lines[] = "duration {$durationPerImage}";
        }

        $lastSafe = str_replace(['\\', "'"], ['/', "\\'"], $imagePaths[count($imagePaths) - 1]);
        $lines[] = "file '{$lastSafe}'";

        file_put_contents($concatFile, implode("\n", $lines));

        return $concatFile;
    }

    protected function buildTransformFilter(string $filterMode, int $width, int $height, float $durationPerImage): string
    {
        $mirror = '';
        $zoompan = '';
        $rotate = '';

        if ($filterMode === 'full' || isset($transform['mirror_x']) && $transform['mirror_x']) {
            $mirror = 'mirror=enable=\'1\':x=1,';
        }

        if ($transform['zoom'] != 1.0 || $transform['pan_x'] != 0.0 || $transform['pan_y'] != 0.0) {
            $zoomDuration = max(0.1, $durationPerImage);
            $zoompan = sprintf(
                'zoompan=z=\'min(zoom+%0.4f,1.25)\':d=%0.1f:x=%0.1f:y=%0.1f:s=%dx%d:fps=30',
                0.002,
                $zoomDuration,
                $transform['pan_x'] * $width,
                $transform['pan_y'] * $height,
                $width,
                $height
            ) . ',';
        }

        if ($transform['rotation_deg'] != 0.0) {
            $rotate = sprintf('rotate=%0.1f:', $transform['rotation_deg']);
        }

        $filters = [];
        if (!empty($mirror)) { $filters[] = $mirror; }
        if (!empty($zoompan)) { $filters[] = $zoompan; }
        if (!empty($rotate)) { $filters[] = $rotate; }

        return implode('', $filters);
    }

    protected function buildConcatCommand(string $concatFile, string $outputPath, ?string $audioPath, string $transformFilter = ''): array
    {
        $command = [
            $this->ffmpegPath, '-y',
            '-f', 'concat',
            '-safe', '0',
            '-i', $concatFile,
        ];

        $hasAudio = $audioPath && file_exists($audioPath);
        if ($hasAudio) {
            $command = array_merge($command, ['-i', $audioPath]);
        }

        $baseFilters = [
            '-c:v', 'libx264',
            '-pix_fmt', 'yuv420p',
            '-r', '30',
        ];

        $outputFilters = $baseFilters;
        if (!empty($transformFilter)) {
            $outputFilters[] = '-vf ' . $transformFilter;
        }

        if ($hasAudio) {
            $outputFilters = array_merge($outputFilters, ['-c:a', 'aac', '-shortest']);
        } else {
            $outputFilters[] = '-vn';
        }

        $command = array_merge($command, $outputFilters);

        return array_merge($command, [
            '-progress', 'pipe:1',
            '-nostats',
            $outputPath,
        ]);
    }

    protected function buildXfadeCommand(
        array $imagePaths,
        string $outputPath,
        float $durationPerImage,
        string $transition,
        ?string $audioPath
    ): array {
        $allowedTransitions = ['fade', 'wipeleft', 'wiperight', 'slideleft', 'slideright', 'dissolve'];
        $xfadeType = in_array($transition, $allowedTransitions, true) ? $transition : 'fade';
        $fadeDuration = min(1.0, max(0.25, $durationPerImage * 0.2));

        $command = [$this->ffmpegPath, '-y'];
        foreach ($imagePaths as $imagePath) {
            $command[] = '-loop';
            $command[] = '1';
            $command[] = '-t';
            $command[] = (string) $durationPerImage;
            $command[] = '-i';
            $command[] = $imagePath;
        }

        $hasAudio = $audioPath && file_exists($audioPath);
        if ($hasAudio) {
            $command[] = '-i';
            $command[] = $audioPath;
        }

        $filters = [];
        $count = count($imagePaths);
        for ($i = 0; $i < $count; $i++) {
            $filters[] = "[{$i}:v]fps=30,format=yuv420p[v{$i}]";
        }

        $prevLabel = 'v0';
        for ($i = 1; $i < $count; $i++) {
            $offset = max(0.1, ($i * $durationPerImage) - ($i * $fadeDuration));
            $outLabel = $i === $count - 1 ? 'vout' : "vx{$i}";
            $filters[] = sprintf(
                '[%s][v%d]xfade=transition=%s:duration=%.2f:offset=%.2f[%s]',
                $prevLabel,
                $i,
                $xfadeType,
                $fadeDuration,
                $offset,
                $outLabel
            );
            $prevLabel = $outLabel;
        }

        $command = array_merge($command, [
            '-filter_complex', implode(';', $filters),
            '-map', "[{$prevLabel}]",
        ]);

        if ($hasAudio) {
            $command = array_merge($command, [
                '-map', "{$count}:a?",
                '-c:a', 'aac',
                '-shortest',
            ]);
        }

        return array_merge($command, [
            '-c:v', 'libx264',
            '-pix_fmt', 'yuv420p',
            '-r', '30',
            '-progress', 'pipe:1',
            '-nostats',
            $outputPath,
        ]);
    }

    protected function buildKenBurnsCommand(
        array $imagePaths,
        string $outputPath,
        string $resolution,
        float $durationPerImage,
        ?string $audioPath
    ): array {
        [$width, $height] = $this->parseResolution($resolution);
        $fps = 30;
        $framesPerImage = max(30, (int) round($durationPerImage * $fps));

        $command = [$this->ffmpegPath, '-y'];
        foreach ($imagePaths as $imagePath) {
            $command[] = '-loop';
            $command[] = '1';
            $command[] = '-t';
            $command[] = (string) $durationPerImage;
            $command[] = '-i';
            $command[] = $imagePath;
        }

        $hasAudio = $audioPath && file_exists($audioPath);
        if ($hasAudio) {
            $command[] = '-i';
            $command[] = $audioPath;
        }

        $filters = [];
        $concatInputs = [];
        $count = count($imagePaths);

        for ($i = 0; $i < $count; $i++) {
            $filters[] = sprintf(
                "[%d:v]scale=%d:%d,zoompan=z='min(zoom+0.0015,1.18)':d=%d:x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':s=%dx%d:fps=%d,format=yuv420p[vz%d]",
                $i,
                $width * 2,
                $height * 2,
                $framesPerImage,
                $width,
                $height,
                $fps,
                $i
            );
            $concatInputs[] = "[vz{$i}]";
        }

        if ($count > 1) {
            $filters[] = implode('', $concatInputs) . "concat=n={$count}:v=1:a=0[vout]";
            $finalLabel = 'vout';
        } else {
            $finalLabel = 'vz0';
        }

        $command = array_merge($command, [
            '-filter_complex', implode(';', $filters),
            '-map', "[{$finalLabel}]",
        ]);

        if ($hasAudio) {
            $command = array_merge($command, [
                '-map', "{$count}:a?",
                '-c:a', 'aac',
                '-shortest',
            ]);
        }

        return array_merge($command, [
            '-c:v', 'libx264',
            '-pix_fmt', 'yuv420p',
            '-r', '30',
            '-progress', 'pipe:1',
            '-nostats',
            $outputPath,
        ]);
    }

    protected function parseProgress(string $buffer, float $totalDuration, callable $callback): void
    {
        if (preg_match('/out_time_ms=(\d+)/', $buffer, $matches)) {
            $seconds = ((int) $matches[1]) / 1000000;
            $pct = (int) min(99, max(0, round(($seconds / $totalDuration) * 100)));
            $callback(gmdate('H:i:s', (int) $seconds), $pct);
            return;
        }

        if (preg_match('/time=(\d+:\d+:\d+\.\d+)/', $buffer, $matches)) {
            $callback($matches[1], 50);
        }
    }

    protected function cleanupDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $file;
            if (is_file($path)) {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }

    public function doctor(): array
    {
        $ffmpegOk = false;
        $ffmpegVersion = null;

        try {
            $process = new Process([$this->ffmpegPath, '-version']);
            $process->run();

            if ($process->isSuccessful()) {
                $ffmpegOk = true;
                $output = $process->getOutput();
                if (preg_match('/ffmpeg version ([^\s]+)/', $output, $matches)) {
                    $ffmpegVersion = $matches[1];
                }
            }
        } catch (\Throwable $e) {
            // Binary unavailable
        }

        return [
            'ffmpeg_ok' => $ffmpegOk,
            'ffmpeg_version' => $ffmpegVersion,
            'ffmpeg_path' => $this->ffmpegPath,
            'renders_path' => $this->rendersPath,
            'renders_exists' => is_dir($this->rendersPath),
        ];
    }

    public function listRenders(): array
    {
        if (!is_dir($this->rendersPath)) {
            return [];
        }

        $files = scandir($this->rendersPath);
        $renders = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitkeep') {
                continue;
            }

            $filePath = $this->rendersPath . DIRECTORY_SEPARATOR . $file;
            if (!is_file($filePath) || !str_ends_with(strtolower($file), '.mp4')) {
                continue;
            }

            $renders[] = [
                'name' => $file,
                'path' => $filePath,
                'size' => filesize($filePath),
                'created' => date('Y-m-d H:i:s', filectime($filePath)),
                'download_url' => '/api/video/download/' . urlencode($file),
            ];
        }

        usort($renders, fn ($a, $b) => $b['created'] <=> $a['created']);

        return $renders;
    }

    public function getRenderPath(string $filename): ?string
    {
        $safeName = basename($filename);
        $fullPath = $this->rendersPath . DIRECTORY_SEPARATOR . $safeName;

        return is_file($fullPath) ? $fullPath : null;
    }
}