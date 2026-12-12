<?php

namespace App\Http\Controllers;

use App\Jobs\RenderVideoJob;
use App\Models\VideoJob;
use App\Services\FalAiVideoService;
use App\Services\MediaVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VideoController extends Controller
{
    protected FalAiVideoService $falAi;
    protected MediaVideoService $video;

    public function __construct(FalAiVideoService $falAi, MediaVideoService $video)
    {
        $this->falAi = $falAi;
        $this->video = $video;
    }

    /**
     * Upload an authorized source image for AI Image-to-Video Studio.
     */
    public function upload(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|file|image|mimes:png,jpg,jpeg,webp|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $file = $request->file('image');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = Str::uuid().'.'.$extension;

        $stored = Storage::disk('public')->putFileAs(
            'video-sources',
            $file,
            $filename
        );

        if (! $stored) {
            return response()->json(['success' => false, 'error' => 'Failed to store image.'], 500);
        }

        $url = url('/api/video/source/'.urlencode($filename));

        return response()->json([
            'success' => true,
            'image_url' => $url,
            'image_path' => $stored,
        ]);
    }

    /**
     * Serve uploaded AI Studio source image cleanly without requiring symlink.
     */
    public function serveSource(string $filename): BinaryFileResponse|JsonResponse
    {
        $safe = basename($filename);
        $path = storage_path('app/public/video-sources/'.$safe);
        if (! is_file($path)) {
            return response()->json(['error' => 'Source image not found.'], 404);
        }

        return response()->file($path);
    }

    /**
     * Submit a consent-confirmed AI image-to-video generation job.
     */
    public function createJob(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image_url' => 'required|url',
            'prompt' => 'sometimes|nullable|string|max:500',
            'motion_preset' => 'sometimes|string|in:gentle,portrait,cinematic',
            'consent_confirmed' => 'required|accepted',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->falAi->submitJob([
            'image_url' => $request->image_url,
            'prompt' => $request->prompt ?? 'Animate the image with subtle natural motion.',
            'motion_preset' => $request->motion_preset ?? 'gentle',
        ]);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'error' => $result['error'] ?? 'Failed to submit video job.',
            ], 502);
        }

        $job = VideoJob::create([
            'user_id' => $request->user()->id,
            'provider' => 'fal_ai',
            'provider_job_id' => $result['provider_job_id'],
            'source_image_path' => $request->image_url,
            'prompt' => $request->prompt ?? null,
            'motion_preset' => $request->motion_preset ?? 'gentle',
            'consent_confirmed' => true,
            'ai_generated' => true,
            'status' => $result['status'] ?? VideoJob::STATUS_PROCESSING,
            'output_url' => $result['output_url'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'job' => [
                'id' => $job->id,
                'provider_job_id' => $job->provider_job_id,
                'status' => $job->status,
                'ai_generated' => true,
                'ai_label' => 'AI-generated content • Not identity evidence',
                'output_url' => $job->output_url,
            ],
        ]);
    }

    /**
     * Return status of a video job (polling fal.ai if still processing).
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $job = VideoJob::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (! $job) {
            return response()->json(['success' => false, 'error' => 'Video job not found.'], 404);
        }

        if ($job->status === VideoJob::STATUS_PROCESSING && $job->provider_job_id) {
            $poll = $this->falAi->pollStatus($job->provider_job_id);
            if ($poll['success']) {
                $job->update([
                    'status' => $poll['status'] ?? $job->status,
                    'output_url' => $poll['output_url'] ?? $job->output_url,
                    'error_message' => ($poll['status'] ?? '') === VideoJob::STATUS_FAILED
                        ? ($poll['error'] ?? 'Generation failed.')
                        : $job->error_message,
                ]);
                $job->refresh();
            }
        }

        return response()->json([
            'success' => true,
            'job' => [
                'id' => $job->id,
                'provider_job_id' => $job->provider_job_id,
                'source_image_path' => $job->source_image_path,
                'prompt' => $job->prompt,
                'motion_preset' => $job->motion_preset,
                'consent_confirmed' => (bool) $job->consent_confirmed,
                'ai_generated' => (bool) ($job->ai_generated ?? true),
                'ai_label' => 'AI-generated content • Not identity evidence',
                'status' => $job->status,
                'output_url' => $job->output_url,
                'thumbnail_url' => $job->thumbnail_url,
                'error_message' => $job->error_message,
                'created_at' => $job->created_at->toISOString(),
                'updated_at' => $job->updated_at->toISOString(),
            ],
        ]);
    }

    /**
     * List the authenticated user's video jobs.
     */
    public function index(Request $request): JsonResponse
    {
        $jobs = VideoJob::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'jobs' => $jobs->map(fn ($job) => [
                'id' => $job->id,
                'provider_job_id' => $job->provider_job_id,
                'status' => $job->status,
                'motion_preset' => $job->motion_preset,
                'ai_generated' => (bool) ($job->ai_generated ?? true),
                'output_url' => $job->output_url,
                'thumbnail_url' => $job->thumbnail_url,
                'created_at' => $job->created_at->toISOString(),
            ])->values(),
        ]);
    }

    /**
     * Gallery of completed AI-generated video jobs.
     */
    public function gallery(Request $request): JsonResponse
    {
        $jobs = VideoJob::where('user_id', $request->user()->id)
            ->where('status', VideoJob::STATUS_COMPLETED)
            ->whereNotNull('output_url')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'gallery' => $jobs->map(fn ($job) => [
                'id' => $job->id,
                'output_url' => $job->output_url,
                'thumbnail_url' => $job->thumbnail_url,
                'motion_preset' => $job->motion_preset,
                'prompt' => $job->prompt,
                'ai_generated' => (bool) ($job->ai_generated ?? true),
                'ai_label' => 'AI-generated content • Not identity evidence',
                'created_at' => $job->created_at->toISOString(),
            ])->values(),
        ]);
    }

    // ===== Local Desktop FFmpeg Workbench Methods =====

    public function uploadBatch(Request $request): JsonResponse
    {
        $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => 'required|file|mimes:png,jpg,jpeg,webp|max:20480',
        ]);

        $uploadDir = config('qa_studio.video_uploads_path', storage_path('app/video-uploads'));
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $savedPaths = [];
        foreach ($request->file('images') as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = Str::uuid()->toString().'.'.$ext;
            $file->move($uploadDir, $filename);
            $savedPaths[] = $uploadDir.DIRECTORY_SEPARATOR.$filename;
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
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $filename = 'audio_'.Str::uuid()->toString().'.'.$ext;
        $file->move($uploadDir, $filename);

        return response()->json([
            'success' => true,
            'path' => $uploadDir.DIRECTORY_SEPARATOR.$filename,
            'filename' => $filename,
        ]);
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
        $outputName = $validated['outputName'] ?? ('render_'.date('Ymd_His').'.mp4');
        $resolution = $validated['resolution'] ?? '1280x720';
        $duration = (float) ($validated['durationPerImage'] ?? 5.0);
        $transition = $validated['transition'] ?? 'fade';
        $mode = $validated['mode'] ?? 'slideshow';

        Cache::put("render_status:{$renderId}", [
            'render_id' => $renderId,
            'output_name' => $outputName,
            'resolution' => $resolution,
            'mode' => $mode,
            'status' => 'queued',
            'progress' => 0,
            'progress_time' => null,
            'output_path' => null,
            'error_message' => null,
        ], now()->addHours(12));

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

    public function history(): JsonResponse
    {
        if (! Schema::hasTable('qa_studio_render_jobs')) {
            return response()->json([]);
        }

        return response()->json(
            DB::table('qa_studio_render_jobs')->orderByDesc('id')->limit(25)->get()
        );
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
        if (! $path) {
            return response()->json(['error' => 'Render file not found'], 404);
        }

        return response()->download($path);
    }

    public function preview(string $filename): BinaryFileResponse|JsonResponse
    {
        $path = $this->video->getRenderPath($filename);
        if (! $path) {
            return response()->json(['error' => 'Render file not found'], 404);
        }

        return response()->file($path, ['Content-Type' => 'video/mp4']);
    }
}
