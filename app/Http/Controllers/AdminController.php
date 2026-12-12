<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VerificationSession;
use App\Models\VideoJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $query = User::orderByDesc('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->limit(100)->get();

        return response()->json([
            'success' => true,
            'users' => $users->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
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
            $search = $request->string('search')->toString();
            $query->where(function ($outer) use ($search) {
                $outer->where('provider_reference_id', 'like', "%{$search}%")
                    ->orWhere('applicant_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                           ->orWhere('email', 'like', "%{$search}%");
                    });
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
            $search = $request->string('search')->toString();
            $query->where(function ($outer) use ($search) {
                $outer->where('provider_job_id', 'like', "%{$search}%")
                    ->orWhere('motion_preset', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                           ->orWhere('email', 'like', "%{$search}%");
                    });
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
                'ai_generated' => (bool) ($j->ai_generated ?? true),
                'output_url' => $j->output_url,
                'error_message' => $j->error_message,
                'created_at' => $j->created_at->toISOString(),
            ])->values(),
        ]);
    }

    public function activity(): JsonResponse
    {
        $events = collect();

        foreach (User::orderByDesc('id')->limit(20)->get() as $u) {
            $events->push([
                'type' => 'user_registered',
                'actor' => $u->email,
                'summary' => "User {$u->name} registered ({$u->role})",
                'status' => 'active',
                'timestamp' => $u->created_at->toISOString(),
            ]);
        }

        foreach (VerificationSession::with('user')->orderByDesc('updated_at')->limit(20)->get() as $s) {
            $events->push([
                'type' => 'kyc_session',
                'actor' => $s->user?->email ?? 'unknown',
                'summary' => "KYC {$s->provider} session #{$s->id} ({$s->status})",
                'status' => $s->status,
                'timestamp' => ($s->reviewed_at ?? $s->updated_at)->toISOString(),
            ]);
        }

        foreach (VideoJob::with('user')->orderByDesc('updated_at')->limit(20)->get() as $j) {
            $events->push([
                'type' => 'ai_video_job',
                'actor' => $j->user?->email ?? 'unknown',
                'summary' => "AI video job #{$j->id} ({$j->motion_preset}) — {$j->status}",
                'status' => $j->status,
                'timestamp' => $j->updated_at->toISOString(),
            ]);
        }

        $sorted = $events->sortByDesc('timestamp')->take(40)->values();

        return response()->json([
            'success' => true,
            'activity' => $sorted,
        ]);
    }

    public function stats(): JsonResponse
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
