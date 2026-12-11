<?php

namespace App\Http\Controllers;

use App\Jobs\RenderVideoJob;
use App\Services\MediaVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoController extends Controller
{
    protected MediaVideoService $video;

    public function __construct(MediaVideoService $video)
    {
        $this->video = $video;
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => 'required|file|mimes:png,jpg,jpeg,webp|max:20480',
        ]);

        $uploadDir = config('qa_studio.video_uploads_path', storage_path('app/video-uploads'));
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $savedPaths = [];
        foreach ($request->file('images') as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = Str::uuid()->toString() . '.' . $ext;
            $file->move($uploadDir, $filename);
            $savedPaths[] = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        }

        return response()->json([
            'success' => true,
            'paths' => $savedPaths,
            'count' => count($savedPaths),
        ]);
    }

    public function uploadAudio(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => 'required|file|mimes:mp3,wav,aac,m4a,ogg|max:51200',
        ]);

        $uploadDir = config('qa_studio.video_uploads_path', storage_path('app/video-uploads'));
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $filename = 'audio_' . Str::uuid()->toString() . '.' . $ext;
        $file->move($uploadDir, $filename);

        return response()->json([
            'success' => true,
            'path' => $uploadDir . DIRECTORY_SEPARATOR . $filename,
            'filename' => $filename,
        ]);
    }

    public function history(): JsonResponse
    {
        if (!Schema::hasTable('qa_studio_render_jobs')) {
            return response()->json([]);
        }

        $rows = DB::table('qa_studio_render_jobs')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return response()->json($rows);
    }

    public function render(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => 'required|string',
            'outputName' => 'sometimes|nullable|string|max:120',
            'resolution' => 'sometimes|string|in:1280x720,1080x1920,1920x1080',
            'durationPerImage' => 'sometimes|numeric|min:1|max:60',
            'transition' => 'sometimes|string|in:fade,wipeleft,wiperight,slideleft,slideright,dissolve,none',
            'mode' => 'sometimes|string|in:slideshow,ken_burns',
            'audioPath' => 'sometimes|nullable|string',
        ]);

        $renderId = Str::uuid()->toString();
        $outputName = $validated['outputName'] ?? ('render_' . date('Ymd_His') . '.mp4');
        $resolution = $validated['resolution'] ?? '1280x720';
        $duration = (float) ($validated['durationPerImage'] ?? 5.0);
        $transition = $validated['transition'] ?? 'fade';
        $mode = $validated['mode'] ?? 'slideshow';

        $initialPayload = [
            'render_id' => $renderId,
            'output_name' => $outputName,
            'resolution' => $resolution,
            'mode' => $mode,
            'status' => 'queued',
            'progress' => 0,
            'progress_time' => null,
            'output_path' => null,
            'error_message' => null,
        ];
        Cache::put("render_status:{$renderId}", $initialPayload, now()->addHours(12));

        $job = new RenderVideoJob(
            $validated['images'],
            $outputName,
            $resolution,
            $duration,
            $transition,
            $validated['audioPath'] ?? null,
            $mode,
            $renderId
        );

        dispatch($job);

        return response()->json([
            'success' => true,
            'message' => 'Render job queued',
            'render_id' => $renderId,
            'output_name' => $job->outputName,
            'resolution' => $job->resolution,
            'duration_per_image' => $job->durationPerImage,
            'mode' => $job->mode,
        ]);
    }

    public function status(string $renderId): JsonResponse
    {
        $cached = Cache::get("render_status:{$renderId}");
        if ($cached) {
            return response()->json($cached);
        }

        if (Schema::hasTable('qa_studio_render_jobs')) {
            $row = DB::table('qa_studio_render_jobs')->where('render_id', $renderId)->first();
            if ($row) {
                return response()->json((array) $row);
            }
        }

        return response()->json(['error' => 'Render job not found'], 404);
    }

    public function doctor(): JsonResponse
    {
        return response()->json($this->video->doctor());
    }

    public function renders(): JsonResponse
    {
        return response()->json($this->video->listRenders());
    }

    public function download(string $filename): BinaryFileResponse|JsonResponse
    {
        $path = $this->video->getRenderPath($filename);
        if (!$path) {
            return response()->json(['error' => 'Render file not found'], 404);
        }

        return response()->download($path);
    }

    public function preview(string $filename): BinaryFileResponse|JsonResponse
    {
        $path = $this->video->getRenderPath($filename);
        if (!$path) {
            return response()->json(['error' => 'Render file not found'], 404);
        }

        return response()->file($path, ['Content-Type' => 'video/mp4']);
    }
}
