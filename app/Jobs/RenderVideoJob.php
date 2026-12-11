<?php

namespace App\Jobs;

use App\Services\MediaVideoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RenderVideoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $renderId;
    public array $imagePaths;
    public string $outputName;
    public string $resolution;
    public float $durationPerImage;
    public string $transition;
    public ?string $audioPath;
    public string $mode;
    public int $tries = 3;
    public int $retryAfter = 60;

    public function __construct(
        array $imagePaths,
        string $outputName = '',
        string $resolution = '1280x720',
        float $durationPerImage = 5.0,
        string $transition = 'fade',
        ?string $audioPath = null,
        string $mode = 'slideshow',
        ?string $renderId = null
    ) {
        $this->renderId = $renderId ?: Str::uuid()->toString();
        $this->imagePaths = $imagePaths;
        $this->outputName = $outputName ?: ('render_' . date('Ymd_His') . '.mp4');
        $this->resolution = $resolution;
        $this->durationPerImage = $durationPerImage;
        $this->transition = $transition;
        $this->audioPath = $audioPath;
        $this->mode = $mode;
    }

    public function handle(MediaVideoService $videoService): void
    {
        $this->updateStatus('processing', 5, '00:00:00');

        Log::info('RenderVideoJob started', [
            'render_id' => $this->renderId,
            'image_count' => count($this->imagePaths),
        ]);

        $result = $videoService->createSlideshow(
            $this->imagePaths,
            $this->outputName,
            $this->resolution,
            $this->durationPerImage,
            $this->transition,
            $this->audioPath,
            function (string $progressTime, int $percent = 50) {
                $this->updateStatus('processing', $percent, $progressTime);
            },
            $this->mode
        );

        if ($result['success'] ?? false) {
            $this->updateStatus('completed', 100, null, $result['output_path'] ?? null);
        } else {
            $this->updateStatus('failed', 0, null, null, $result['error'] ?? 'Render failed');
        }

        Log::info('RenderVideoJob finished', [
            'render_id' => $this->renderId,
            'success' => $result['success'] ?? false,
            'output' => $result['output_path'] ?? null,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        $this->updateStatus('failed', 0, null, null, $exception->getMessage());

        Log::error('RenderVideoJob failed', [
            'render_id' => $this->renderId,
            'error' => $exception->getMessage(),
        ]);
    }

    protected function updateStatus(
        string $status,
        int $progress,
        ?string $progressTime = null,
        ?string $outputPath = null,
        ?string $errorMessage = null
    ): void {
        $payload = [
            'render_id' => $this->renderId,
            'output_name' => $this->outputName,
            'resolution' => $this->resolution,
            'mode' => $this->mode,
            'status' => $status,
            'progress' => $progress,
            'progress_time' => $progressTime,
            'output_path' => $outputPath,
            'error_message' => $errorMessage,
            'updated_at' => now()->toISOString(),
        ];

        Cache::put("render_status:{$this->renderId}", $payload, now()->addHours(12));

        if (Schema::hasTable('qa_studio_render_jobs')) {
            DB::table('qa_studio_render_jobs')->updateOrInsert(
                ['render_id' => $this->renderId],
                [
                    'output_name' => $this->outputName,
                    'resolution' => $this->resolution,
                    'mode' => $this->mode,
                    'status' => $status,
                    'progress' => $progress,
                    'progress_time' => $progressTime,
                    'output_path' => $outputPath,
                    'error_message' => $errorMessage,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
