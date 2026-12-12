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
     * Start a verification session: record user consent, create/retrieve applicant,
     * and issue a short-lived SDK access token for the official Sumsub mobile SDK.
     */
    public function session(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'consent_confirmed' => 'sometimes|boolean',
            'level_name' => 'sometimes|string|max:100',
        ]);

        if (array_key_exists('consent_confirmed', $validated) && ! $validated['consent_confirmed']) {
            return response()->json([
                'success' => false,
                'error' => 'User privacy notice and consent must be confirmed before starting verification.',
            ], 422);
        }

        $user = $request->user();
        $levelName = $validated['level_name'] ?? config('services.sumsub.level_name', 'basic-kyc-level');

        $session = VerificationSession::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if (! $session || ! in_array($session->status, [VerificationSession::STATUS_PENDING, VerificationSession::STATUS_NEEDS_ATTENTION], true)) {
            $sumsubResult = $this->sumsub->createApplicant(
                (string) $user->id,
                ['email' => $user->email],
                $levelName
            );

            if (! $sumsubResult['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $sumsubResult['error'] ?? 'Failed to create verification applicant.',
                ], 502);
            }

            $session = VerificationSession::create([
                'user_id' => $user->id,
                'provider' => 'sumsub',
                'applicant_id' => $sumsubResult['applicant_id'],
                'status' => VerificationSession::STATUS_PENDING,
                'level_name' => $levelName,
                'consent_confirmed' => (bool) ($validated['consent_confirmed'] ?? true),
                'consent_given_at' => now(),
            ]);
        }

        if (! $session->applicant_id) {
            return response()->json([
                'success' => false,
                'error' => 'Verification session has no applicant reference.',
            ], 500);
        }

        $tokenResult = $this->sumsub->generateAccessToken(
            (string) $user->id,
            $session->level_name ?? $levelName,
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
            'provider' => 'sumsub',
            'session' => [
                'id' => $session->id,
                'status' => $session->status,
                'provider_reference_id' => $session->provider_reference_id,
                'applicant_id' => $session->applicant_id,
                'level_name' => $session->level_name,
                'consent_confirmed' => $session->consent_confirmed,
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
                'provider' => $session->provider,
                'status' => $session->status,
                'provider_reference_id' => $session->provider_reference_id,
                'applicant_id' => $session->applicant_id,
                'level_name' => $session->level_name,
                'reviewed_at' => $session->reviewed_at?->toISOString(),
                'result_summary' => $session->result_summary,
            ],
        ]);
    }

    /**
     * Sumsub webhook endpoint. No session auth; authenticity is proven via
     * HMAC-SHA256 signature verification on the backend.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('X-Payload-Digest')
            ?? $request->header('X-Signature-Hmac-Sha256')
            ?? $request->header('X-Signature');

        if (! $this->sumsub->verifySignature($signature, $payload)) {
            Log::warning('Sumsub webhook signature verification failed');

            return response()->json(['success' => false, 'error' => 'Invalid signature.'], 401);
        }

        $data = json_decode($payload, true);
        if (! is_array($data)) {
            return response()->json(['success' => false, 'error' => 'Invalid payload.'], 400);
        }

        $applicantId = $data['applicantId'] ?? null;
        $reviewAnswer = $data['reviewResult']['reviewAnswer'] ?? null;
        $reviewStatus = $reviewAnswer ?? ($data['reviewStatus'] ?? null);

        if ($applicantId) {
            $mapped = $reviewStatus
                ? SumsubService::mapReviewStatus((string) $reviewStatus)
                : VerificationSession::STATUS_PENDING;

            VerificationSession::where('applicant_id', $applicantId)
                ->update([
                    'provider_reference_id' => $data['inspectionId'] ?? $applicantId,
                    'status' => $mapped,
                    'result_summary' => $data,
                    'reviewed_at' => now(),
                ]);
        }

        return response()->json(['success' => true]);
    }
}
