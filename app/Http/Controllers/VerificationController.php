<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use App\Services\VerificationForensicsService;
use App\Services\MediaVideoService;
use App\Services\QaFixtureService;
use App\Jobs\RenderVideoJob;

class VerificationController extends Controller
{
    protected VerificationForensicsService $forensics;
    protected MediaVideoService $media;
    protected QaFixtureService $fixtures;

    public function __construct(
        VerificationForensicsService $forensics,
        MediaVideoService $media,
        QaFixtureService $fixtures
    ) {
        $this->forensics = $forensics;
        $this->media = $media;
        $this->fixtures = $fixtures;
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'qa-studio-verification-api',
            'version' => '1.0.0',
            'timestamp' => now()->toISOString(),
        ]);
    }

    public function livenessChallenge(Request $request): JsonResponse
    {
        $challenge = $this->forensics->generateLivenessChallenge();
        Cache::put('liveness_challenge:' . $challenge['challenge_id'], $challenge, now()->addMinutes(5));
        if ($request->hasSession()) {
            $request->session()->put('liveness_challenge', $challenge);
        }

        return response()->json([
            'challenge' => $challenge,
            'expires_at' => now()->addMinutes(5)->toISOString(),
        ]);
    }

    public function verifySubmit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mrz' => 'nullable|string',
            'image' => 'nullable|image|max:10240',
            'liveness_response' => 'nullable|string',
            'device_id' => 'required|string',
            'session_id' => 'nullable|string',
        ]);

        $challenge = $request->hasSession() ? $request->session()->get('liveness_challenge') : null;

        $riskScore = $this->forensics->calculateRiskScore(
            $validated['device_id'],
            isset($validated['image']) ? $validated['image']->getRealPath() : null,
            $validated['liveness_response'] ?? null,
            $challenge
        );

        $verdict = $this->forensics->riskScoreToVerdict($riskScore);

        $session = [
            'device_id' => $validated['device_id'],
            'mrz' => $validated['mrz'] ?? null,
            'risk_score' => $riskScore,
            'verdict' => $verdict,
            'created_at' => now()->toISOString(),
        ];

        $sessions = Cache::get('verification_sessions', []);
        $sessions[] = $session;
        Cache::put('verification_sessions', $sessions, now()->addHours(24));

        if ($request->hasSession()) {
            $request->session()->push('verification_sessions', $session);
        }

        return response()->json([
            'status' => 'processed',
            'risk_score' => $riskScore,
            'verdict' => $verdict,
            'session' => $session,
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $sessions = $request->hasSession()
            ? $request->session()->get('verification_sessions', Cache::get('verification_sessions', []))
            : Cache::get('verification_sessions', []);

        return response()->json([
            'sessions' => array_values($sessions),
            'count' => count($sessions),
        ]);
    }

    public function renderVideo(Request $request): JsonResponse
    {
        $request->validate([
            'images' => 'required|array',
            'images.*' => 'image',
        ]);

        $job = new RenderVideoJob($request->file('images'));
        dispatch($job);

        return response()->json([
            'status' => 'queued',
            'job_id' => $job->getJobId() ?? 'pending',
        ]);
    }

    public function generateFixture(Request $request)
    {
        $svg = $this->fixtures->generateQaFixtureCard(
            $request->input('id', 'QA-000123'),
            $request->input('name', 'QA SAMPLE')
        );

        return response($svg)
            ->header('Content-Type', 'image/svg+xml');
    }
}