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
    protected string $baseUrl = 'https://api.sumsub.com';
    protected string $appToken = '';
    protected string $appSecret = '';
    protected ?string $webhookSecret = null;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.sumsub.base_url', 'https://api.sumsub.com'), '/');
        $this->http = new Client([
            'base_uri' => $this->baseUrl.'/',
            'timeout' => 30,
        ]);
        $this->appToken = (string) config('services.sumsub.app_token', '');
        $this->appSecret = (string) config('services.sumsub.app_secret', '');
        $this->webhookSecret = config('services.sumsub.webhook_secret');
    }

    public function isConfigured(): bool
    {
        return $this->appToken !== '' && $this->appSecret !== '';
    }

    /**
     * Build Sumsub signed request headers per docs.sumsub.com.
     */
    protected function signedHeaders(string $method, string $pathWithQuery, string $body = ''): array
    {
        $ts = (string) time();
        $signature = hash_hmac('sha256', $ts.strtoupper($method).'/'.$pathWithQuery.$body, $this->appSecret);

        return [
            'X-App-Token' => $this->appToken,
            'X-App-Access-Ts' => $ts,
            'X-App-Access-Sig' => $signature,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Create a Sumsub applicant for a user.
     *
     * @return array{success: bool, applicant_id?: string, error?: string}
     */
    public function createApplicant(string $externalUserId, array $info = [], string $levelName = 'basic-kyc-level'): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Sumsub API credentials (SUMSUB_APP_TOKEN / SUMSUB_APP_SECRET) are not configured on the backend.',
            ];
        }

        try {
            $payload = array_merge([
                'externalUserId' => $externalUserId,
            ], $info);

            $body = json_encode($payload);
            $path = 'resources/applicants?levelName='.urlencode($levelName);

            $response = $this->http->post($path, [
                'headers' => $this->signedHeaders('POST', $path, $body),
                'body' => $body,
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
    public function generateAccessToken(string $externalUserId, string $levelName = 'basic-kyc-level', int $ttlInSecs = 900): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Sumsub API credentials (SUMSUB_APP_TOKEN / SUMSUB_APP_SECRET) are not configured on the backend.',
            ];
        }

        try {
            $path = 'resources/accessTokens?userId='.urlencode($externalUserId)
                .'&levelName='.urlencode($levelName)
                .'&ttlInSecs='.$ttlInSecs;

            $response = $this->http->post($path, [
                'headers' => $this->signedHeaders('POST', $path, ''),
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
    public function verifySignature(?string $signature, string $payload): bool
    {
        $secret = $this->webhookSecret ?: config('services.sumsub.webhook_secret');
        if (empty($secret) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * Map Sumsub review result / answer to our session status.
     */
    public static function mapReviewStatus(string $result): string
    {
        return match (strtolower($result)) {
            'green', 'approved', 'completed' => VerificationSession::STATUS_APPROVED,
            'red', 'rejected', 'final' => VerificationSession::STATUS_REJECTED,
            'yellow', 'review', 'onhold', 'retry' => VerificationSession::STATUS_NEEDS_ATTENTION,
            default => VerificationSession::STATUS_PENDING,
        };
    }
}
