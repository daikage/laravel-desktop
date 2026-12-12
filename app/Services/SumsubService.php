<?php

namespace App\Services;

use App\Models\VerificationSession;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class SumsubService
{
    protected Client $http;
    protected string $baseUrl;
    protected string $appToken;
    protected string $appSecret;
    protected ?string $webhookSecret;

    public function __construct()
    {
        $this->http = new Client([
            'base_uri' => config('services.sumsub.base_url', 'https://api.sumsub.com') . '/',
            'timeout' => 30,
        ]);
        $this->appToken = config('services.sumsub.app_token', '');
        $this->appSecret = config('services.sumsub.app_secret', '');
        $this->webhookSecret = config('services.sumsub.webhook_secret');
    }

    /**
     * Create a Sumsub applicant for a user.
     *
     * @return array{success: bool, applicant_id?: string, error?: string}
     */
    public function createApplicant(string $externalUserId, array $info = []): array
    {
        try {
            $payload = array_merge([
                'externalUserId' => $externalUserId,
            ], $info);

            $response = $this->http->post('resources/applicants', [
                'auth' => [$this->appToken, $this->appSecret],
                'json' => $payload,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'applicant_id' => $data['id'] ?? null,
                'applicant' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('Sumsub createApplicant failed', [
                'error' => $e->getMessage(),
                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            return [
                'success' => false,
                'error' => $e->hasResponse() ? 'Sumsub API error ('.$e->getResponse()->getStatusCode().')' : $e->getMessage(),
            ];
        } catch (Exception $e) {
            Log::error('Sumsub createApplicant exception', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Issue a short-lived SDK access token for an applicant.
     *
     * @return array{success: bool, token?: string, error?: string}
     */
    public function generateAccessToken(string $applicantId, string $levelName, int $ttlInSecs = 900): array
    {
        try {
            $response = $this->http->post("resources/accessTokens/{$levelName}", [
                'auth' => [$this->appToken, $this->appSecret],
                'json' => [
                    'applicantId' => $applicantId,
                    'ttlInSecs' => $ttlInSecs,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'token' => $data['token'] ?? null,
            ];
        } catch (RequestException $e) {
            Log::error('Sumsub generateAccessToken failed', [
                'error' => $e->getMessage(),
                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            return [
                'success' => false,
                'error' => $e->hasResponse() ? 'Sumsub API error ('.$e->getResponse()->getStatusCode().')' : $e->getMessage(),
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Verify a Sumsub webhook signature (HMAC-SHA256 over the raw body).
     */
    public function verifySignature(string $signature, string $payload): bool
    {
        if (empty($this->webhookSecret) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $this->webhookSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Map Sumsub review result to our session status.
     */
    public static function mapReviewStatus(string $result): string
    {
        return match (strtolower($result)) {
            'green', 'approved' => VerificationSession::STATUS_APPROVED,
            'red', 'rejected' => VerificationSession::STATUS_REJECTED,
            'yellow', 'review' => VerificationSession::STATUS_NEEDS_ATTENTION,
            default => VerificationSession::STATUS_PENDING,
        };
    }
}
