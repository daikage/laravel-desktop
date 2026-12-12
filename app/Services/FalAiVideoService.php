<?php

namespace App\Services;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class FalAiVideoService
{
    protected Client $http;
    protected string $endpoint;
    protected ?string $apiKey;

    public function __construct()
    {
        $this->http = new Client([
            'timeout' => 60,
        ]);
        $this->endpoint = rtrim((string) config('services.falai.endpoint', 'https://queue.fal.run/fal-ai/kling-video/v1.6/standard/image-to-video'), '/');
        $this->apiKey = config('services.falai.key');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiKey);
    }

    /**
     * Submit an image-to-video generation job to fal.ai.
     *
     * @param  array{image_url: string, prompt?: string, motion_preset?: string} $input
     * @return array{success: bool, provider_job_id?: string, status?: string, output_url?: string, error?: string}
     */
    public function submitJob(array $input): array
    {
        try {
            if (! $this->isConfigured()) {
                return ['success' => false, 'error' => 'FAL_AI_KEY is not configured on the backend.'];
            }

            $prompt = trim((string) ($input['prompt'] ?? ''));
            if ($prompt === '') {
                $prompt = match ($input['motion_preset'] ?? 'gentle') {
                    'portrait' => 'Subtle natural portrait animation with gentle breathing and blinking.',
                    'cinematic' => 'Smooth cinematic slow camera dolly movement across the scene.',
                    default => 'Gentle subtle natural movement.',
                };
            }

            $payload = [
                'image_url' => $input['image_url'],
                'prompt' => $prompt,
            ];

            $response = $this->http->post($this->endpoint, [
                'headers' => [
                    'Authorization' => 'Key '.$this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $data = json_decode($response->getBody()->getContents(), true) ?? [];
            $outputUrl = $data['video']['url'] ?? ($data['data']['video']['url'] ?? null);
            $requestId = $data['request_id'] ?? ('fal_'.uniqid());

            return [
                'success' => true,
                'provider_job_id' => $requestId,
                'status' => $outputUrl ? 'completed' : 'processing',
                'output_url' => $outputUrl,
                'response' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('fal.ai submitJob failed', [
                'error' => $e->getMessage(),
                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            return [
                'success' => false,
                'error' => $e->hasResponse() ? 'Video API error ('.$e->getResponse()->getStatusCode().')' : $e->getMessage(),
            ];
        } catch (Exception $e) {
            Log::error('fal.ai submitJob exception', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Poll fal.ai for job status and output.
     *
     * @return array{success: bool, status?: string, output_url?: string, error?: string}
     */
    public function pollStatus(string $providerJobId): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'error' => 'FAL_AI_KEY is not configured on the backend.'];
        }

        try {
            $base = preg_replace('#/requests/.*$#', '', $this->endpoint);
            $response = $this->http->get("{$base}/requests/{$providerJobId}", [
                'headers' => [
                    'Authorization' => 'Key '.$this->apiKey,
                    'Accept' => 'application/json',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true) ?? [];

            $status = $data['status'] ?? 'processing';
            $outputUrl = $data['video']['url']
                ?? ($data['data']['video']['url']
                ?? ($data['result']['video']['url'] ?? null));

            if ($outputUrl && strtolower((string) $status) !== 'failed') {
                $status = 'completed';
            }

            return [
                'success' => true,
                'status' => $this->normalizeStatus((string) $status),
                'output_url' => $outputUrl,
                'raw' => $data,
            ];
        } catch (RequestException $e) {
            Log::error('fal.ai pollStatus failed', [
                'error' => $e->getMessage(),
                'response' => $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : null,
            ]);

            return [
                'success' => false,
                'error' => $e->hasResponse() ? 'Video API error ('.$e->getResponse()->getStatusCode().')' : $e->getMessage(),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function normalizeStatus(string $status): string
    {
        return match (strtolower($status)) {
            'completed', 'success', 'succeeded' => 'completed',
            'failed', 'error', 'failure' => 'failed',
            default => 'processing',
        };
    }
}
