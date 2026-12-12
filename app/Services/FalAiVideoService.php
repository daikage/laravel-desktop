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
        $this->endpoint = rtrim(config('services.falai.endpoint', 'https://fal.run/fal-ai/'), '/');
        $this->apiKey = config('services.falai.key');
    }

    /**
     * Submit an image-to-video generation job.
     *
     * @param  array{image_url: string, prompt?: string, motion_preset?: string} $input
     * @return array{success: bool, provider_job_id?: string, status?: string, error?: string}
     */
    public function submitJob(array $input): array
    {
        try {
            if (empty($this->apiKey)) {
                return ['success' => false, 'error' => 'FAL_AI_KEY is not configured on the backend.'];
            }

            $payload = [
                'input' => [
                    'image_url' => $input['image_url'],
                    'prompt' => $input['prompt'] ?? 'Animate the image.',
                ],
            ];

            if (!empty($input['motion_preset'])) {
                $payload['input']['motion_preset'] = $input['motion_preset'];
            }

            $response = $this->http->post("{$this->endpoint}/run", [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'provider_job_id' => $data['request_id'] ?? null,
                'status' => 'processing',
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
        try {
            $response = $this->http->get("{$this->endpoint}/requests/{$providerJobId}", [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Accept' => 'application/json',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            $status = $data['status'] ?? 'processing';
            $outputUrl = $data['data']['video']['url'] ?? ($data['result']['video']['url'] ?? null);

            return [
                'success' => true,
                'status' => $this->normalizeStatus($status),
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
            'in_progress', 'queued', 'pending', 'processing', 'started' => 'processing',
            default => 'processing',
        };
    }
}
