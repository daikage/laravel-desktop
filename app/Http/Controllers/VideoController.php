<?php

namespace App\Http\Controllers;

use App\Models\VideoJob;
use App\Services\FalAiVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Validator;

class VideoController extends Controller
{
    protected FalAiVideoService $video;

    public function __construct(FalAiVideoService $video)
    {
        $this->video = $video;
    }

    /**
     * Upload an authorized source image. Stored on the backend only; a public
     * URL is returned so the video provider can fetch it.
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

        $url = Storage::disk('public')->url($stored);

        return response()->json([
            'success' => true,
            'image_url' => $url,
            'image_path' => $stored,
        ]);
    }

    /**
     * Submit an image-to-video generation job.
     */
    public function createJob(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image_url' => 'required|url',
            'prompt' => 'sometimes|string|max:500',
            'motion_preset' => 'sometimes|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $result = $this->video->submitJob([
            'image_url' => $request->image_url,
            'prompt' => $request->prompt ?? 'Animate the image.',
            'motion_preset' => $request->motion_preset ?? null,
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
            'motion_preset' => $request->motion_preset ?? null,
            'status' => VideoJob::STATUS_PROCESSING,
        ]);

        return response()->json([
            'success' => true,
            'job' => [
                'id' => $job->id,
                'provider_job_id' => $job->provider_job_id,
                'status' => $job->status,
            ],
        ]);
    }

    /**
     * Return the status of a single video job owned by the user.
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $job = VideoJob::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (! $job) {
            return response()->json(['success' => false, 'error' => 'Video job not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'job' => [
                'id' => $job->id,
                'provider_job_id' => $job->provider_job_id,
                'source_image_path' => $job->source_image_path,
                'prompt' => $job->prompt,
                'motion_preset' => $job->motion_preset,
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
                'output_url' => $job->output_url,
                'thumbnail_url' => $job->thumbnail_url,
                'created_at' => $job->created_at->toISOString(),
            ])->values(),
        ]);
    }

    /**
     * Gallery of completed video jobs (preview URLs).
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
                'created_at' => $job->created_at->toISOString(),
            ])->values(),
        ]);
    }
}
