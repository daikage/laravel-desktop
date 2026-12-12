<?php

namespace App\Http\Controllers;

use App\Models\VerificationSession;
use App\Services\SumsubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KycController extends Controller
{
    protected SumsubService $sumsub;

    public function __construct(SumsubService $sumsub)
    {
        $this->sumsub = $sumsub;
    }

    /**
     * Start a verification session: create/retrieve the applicant and issue a
     * short-lived SDK access token the mobile app uses to launch Sumsub.
     */
    public function session(Request $request): JsonResponse
    {
        $user = $request->user();

        $session = VerificationSession::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if (! $session || $session->status !== VerificationSession::STATUS_PENDING) {
            $sumsubResult = $this->sumsub->createApplicant(
                (string) $user->id,
                ['externalUserId' => (string) $user->id, 'clientId' => (string) $user->id]
            );

            if (! $sumsubResult['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $sumsubResult['error'] ?? 'Failed to create verification applicant.',
                ], 502);
            }

            $tokenResult = $this->sumsub->generateAccessToken(
                $sumsubResult['applicant_id'],
                config('services.sumsub.level_name', 'kyc'),
                900
            );

            if (! $tokenResult['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $tokenResult['error'] ?? 'Failed to issue SDK access token.',
                ], 502);
            }

            $session = VerificationSession::create([
                'user_id' => $user->id,
                'provider' => 'sumsub',
                'applicant_id' => $sumsubResult['applicant_id'],
                'status' => VerificationSession::STATUS_PENDING,
                'level_name' => config('services.sumsub.level_name', 'kyc'),
            ]);
        }

        // If we already have a pending session with an applicant, (re)issue a token.
        if (! $session->applicant_id) {
            return response()->json([
                'success' => false,
                'error' => 'Verification session has no applicant reference.',
            ], 500);
        }

        $tokenResult = $this->sumsub->generateAccessToken(
            $session->applicant_id,
            $session->level_name ?? config('services.sumsub.level_name', 'kyc'),
            900
        );

        if (! $tokenResult['success']) {
            return response()->json([
                'success' => false,
                'error' => $tokenResult['error'] ?? 'Failed to issue SDK access token.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'sdk_token' => $tokenResult['token'],
            'session' => [
                'id' => $session->id,
                'status' => $session->status,
                'provider_reference_id' => $session->provider_reference_id,
                'applicant_id' => $session->applicant_id,
            ],
        ]);
    }

    /**
     * Return the current verification status for the authenticated user.
     */
    public function status(Request $request): JsonResponse
    {
        $session = VerificationSession::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->first();

        if (! $session) {
            return response()->json([
                'success' => true,
                'session' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'session' => [
                'id' => $session->id,
                'status' => $session->status,
                'provider_reference_id' => $session->provider_reference_id,
                'level_name' => $session->level_name,
                'reviewed_at' => $session->reviewed_at?->toISOString(),
                'result_summary' => $session->result_summary,
            ],
        ]);
    }

    /**
     * Sumsub webhook endpoint. No session auth; authenticity is proven via
     * HMAC signature verification on the backend.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('X-Signature', $request->header('X-Signature-Hmac-Sha256'));

        if (! $this->sumsub->verifySignature($signature, $payload)) {
            Log::warning('Sumsub webhook signature verification failed');

            return response()->json(['success' => false, 'error' => 'Invalid signature.'], 401);
        }

        $data = json_decode($payload, true);
        if (! $data) {
            return response()->json(['success' => false, 'error' => 'Invalid payload.'], 400);
        }

        $applicantId = $data['applicantId'] ?? null;
        $reviewResult = $data['reviewResult'] ?? null;
        $reviewStatus = $reviewResult['reviewStatus'] ?? null;

        if ($applicantId) {
            VerificationSession::where('applicant_id', $applicantId)
                ->update([
                    'provider_reference_id' => $data['inspectionId'] ?? $applicantId,
                    'status' => $reviewStatus ? SumsubService::mapReviewStatus($reviewStatus) : $data['status'] ?? null,
                    'result_summary' => $data,
                    'reviewed_at' => now(),
                ]);
        }

        return response()->json(['success' => true]);
    }
}
