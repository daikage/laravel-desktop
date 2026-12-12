<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerificationSession;
use App\Models\VideoJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('ensure.admin');
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::orderByDesc('id')->limit(100)->get();

        return response()->json([
            'success' => true,
            'users' => $users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'created_at' => $u->created_at->toISOString(),
            ])->values(),
        ]);
    }

    public function verifications(Request $request): JsonResponse
    {
        $query = VerificationSession::with('user')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('provider_reference_id', 'like', "%{$search}%")
                  ->orWhere('applicant_id', 'like', "%{$search}%");
            })->orWhereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $sessions = $query->limit(100)->get();

        return response()->json([
            'success' => true,
            'verifications' => $sessions->map(fn ($s) => [
                'id' => $s->id,
                'user_id' => $s->user_id,
                'user_name' => $s->user?->name,
                'user_email' => $s->user?->email,
                'provider' => $s->provider,
                'provider_reference_id' => $s->provider_reference_id,
                'applicant_id' => $s->applicant_id,
                'status' => $s->status,
                'level_name' => $s->level_name,
                'reviewed_at' => $s->reviewed_at?->toISOString(),
                'result_summary' => $s->result_summary,
            ])->values(),
        ]);
    }

    public function videoJobs(Request $request): JsonResponse
    {
        $query = VideoJob::with('user')->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('provider_job_id', 'like', "%{$search}%")
                ->orWhereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
        }

        $jobs = $query->limit(100)->get();

        return response()->json([
            'success' => true,
            'video_jobs' => $jobs->map(fn ($j) => [
                'id' => $j->id,
                'user_id' => $j->user_id,
                'user_name' => $j->user?->name,
                'user_email' => $j->user?->email,
                'provider' => $j->provider,
                'provider_job_id' => $j->provider_job_id,
                'status' => $j->status,
                'motion_preset' => $j->motion_preset,
                'output_url' => $j->output_url,
                'error_message' => $j->error_message,
                'created_at' => $j->created_at->toISOString(),
            ])->values(),
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'stats' => [
                'users' => User::count(),
                'admins' => User::where('role', 'admin')->count(),
                'pending_verifications' => VerificationSession::where('status', 'pending')->count(),
                'approved_verifications' => VerificationSession::where('status', 'approved')->count(),
                'rejected_verifications' => VerificationSession::where('status', 'rejected')->count(),
                'processing_videos' => VideoJob::where('status', 'processing')->count(),
                'completed_videos' => VideoJob::where('status', 'completed')->count(),
                'failed_videos' => VideoJob::where('status', 'failed')->count(),
            ],
        ]);
    }
}
