<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VerificationForensicsService
{
    protected array $weights = [7, 3, 1, 7, 3, 1];

    protected array $virtualCameraSignatures = [
        'manycam', 'obs', 'snap camera', 'ip webcam', 'droidcam',
        'virtual camera', 'fake camera', 'emulator', 'qemu',
        'goldfish', 'sdk_gphone', 'android-sdk',
    ];

    protected array $editingSoftwareSignatures = [
        'adobe photoshop', 'gimp', 'canva', 'pillow', 'ffmpeg',
        'stable diffusion', 'comfyui', 'midjourney', 'dall-e',
    ];

    public function validateMRZ(string $mrz): array
    {
        $lines = array_filter(explode("\n", trim($mrz)));

        if (count($lines) === 2) {
            return $this->validateTD3($lines);
        }

        if (count($lines) === 3) {
            return $this->validateTD1($lines);
        }

        return [
            'valid' => false,
            'type' => null,
            'error' => 'Invalid MRZ format: expected 2 lines (TD3) or 3 lines (TD1)',
        ];
    }
    protected function validateTD3(array $lines): array
    {
        if (strlen($lines[0]) !== 44 || strlen($lines[1]) !== 44) {
            return ['valid' => false, 'type' => 'TD3', 'error' => 'TD3 lines must be 44 characters each'];
        }

        $line1 = $lines[0];
        $line2 = $lines[1];

        $docNumber = substr($line1, 0, 9);
        $docCheck = (int) $line1[9];
        $docValid = $this->verifyCheckDigit($docNumber, $docCheck);

        $dob = substr($line1, 13, 6);
        $dobCheck = (int) $line1[20];
        $dobValid = $this->verifyCheckDigit($dob, $dobCheck);

        $exp = substr($line1, 21, 6);
        $expCheck = (int) $line1[28];
        $expValid = $this->verifyCheckDigit($exp, $expCheck);

        $optional = substr($line1, 29, 14);
        $optionalCheck = (int) $line1[43];
        $optionalValid = $this->verifyCheckDigit($optional, $optionalCheck);

        $composite = substr($line2, 0, 10);
        $compositeCheck = (int) $line2[10];
        $compositeValid = $this->verifyCheckDigit($composite, $compositeCheck);

        $valid = $docValid && $dobValid && $expValid && $optionalValid && $compositeValid;

        return [
            'valid' => $valid,
            'type' => 'TD3',
            'checks' => [
                'document_number' => $docValid,
                'date_of_birth' => $dobValid,
                'expiration_date' => $expValid,
                'optional_data' => $optionalValid,
                'composite' => $compositeValid,
            ],
        ];
    }

    protected function validateTD1(array $lines): array
    {
        if (strlen($lines[0]) !== 30 || strlen($lines[1]) !== 30 || strlen($lines[2]) !== 30) {
            return ['valid' => false, 'type' => 'TD1', 'error' => 'TD1 lines must be 30 characters each'];
        }

        $line1 = $lines[0];
        $line2 = $lines[1];
        $line3 = $lines[2];

        $docNumber = substr($line1, 0, 9);
        $docCheck = (int) $line1[9];
        $docValid = $this->verifyCheckDigit($docNumber, $docCheck);

        $dob = substr($line2, 0, 6);
        $dobCheck = (int) $line2[6];
        $dobValid = $this->verifyCheckDigit($dob, $dobCheck);

        $exp = substr($line2, 7, 6);
        $expCheck = (int) $line2[14];
        $expValid = $this->verifyCheckDigit($exp, $expCheck);

        $composite = substr($line3, 0, 29);
        $compositeCheck = (int) $line3[29];
        $compositeValid = $this->verifyCheckDigit($composite, $compositeCheck);

        $valid = $docValid && $dobValid && $expValid && $compositeValid;

        return [
            'valid' => $valid,
            'type' => 'TD1',
            'checks' => [
                'document_number' => $docValid,
                'date_of_birth' => $dobValid,
                'expiration_date' => $expValid,
                'composite' => $compositeValid,
            ],
        ];
    }

    protected function verifyCheckDigit(string $data, int $expected): bool
    {
        $total = 0;
        $weightIndex = 0;

        for ($i = strlen($data) - 1; $i >= 0; $i--) {
            $char = $data[$i];
            $value = $this->charValue($char);
            $total += $value * $this->weights[$weightIndex % 3];
            $weightIndex++;
        }

        $calculated = $total % 10;
        return $calculated === $expected;
    }

    protected function charValue(string $char): int
    {
        if (preg_match('/[0-9]/', $char)) {
            return (int) $char;
        }
        if (preg_match('/[A-Z]/', $char)) {
            return ord($char) - ord('A') + 10;
        }
        if ($char === '<') {
            return 0;
        }
        return 0;
    }
    public function analyzeImage(?string $imagePath): array
    {
        $result = [
            'analyzed' => false,
            'dimensions' => null,
            'mime_type' => null,
            'file_size' => null,
            'sha256' => null,
            'exif_app1' => false,
            'xmp_present' => false,
            'editing_signatures' => [],
            'synthetic_signatures' => [],
            'risk_flags' => [],
        ];

        if (!$imagePath || !file_exists($imagePath)) {
            return $result;
        }

        $result['analyzed'] = true;
        $result['file_size'] = filesize($imagePath);
        $result['sha256'] = hash_file('sha256', $imagePath);
        $result['mime_type'] = mime_content_type($imagePath);

        $size = getimagesize($imagePath);
        if ($size) {
            $result['dimensions'] = ['width' => $size[0], 'height' => $size[1]];
        }

        $content = file_get_contents($imagePath);

        if (strpos($result['mime_type'], 'jpeg') !== false || strpos($result['mime_type'], 'jpg') !== false) {
            $result['exif_app1'] = str_contains($content, "\xFF\xE1");
        }

        $result['xmp_present'] = str_contains($content, 'xmpmeta') || str_contains($content, '<x:xmpmeta');

        $lowerContent = strtolower($content);
        foreach ($this->editingSoftwareSignatures as $signature) {
            if (str_contains($lowerContent, $signature)) {
                $category = in_array($signature, ['stable diffusion', 'comfyui', 'midjourney', 'dall-e'])
                    ? 'synthetic_signatures'
                    : 'editing_signatures';
                $result[$category][] = $signature;
            }
        }

        return $result;
    }

    public function checkVirtualCamera(string $deviceLabel, array $telemetry = []): array
    {
        $flags = [];
        $labelLower = strtolower($deviceLabel ?? '');

        foreach ($this->virtualCameraSignatures as $signature) {
            if (str_contains($labelLower, $signature)) {
                $flags[] = "virtual_camera_label:{$signature}";
            }
        }

        if (!empty($telemetry['is_emulator']) || !empty($telemetry['debugger_attached'])) {
            $flags[] = 'emulator_or_debugger_detected';
        }

        if (!empty($telemetry['android_id']) && str_contains($telemetry['android_id'], 'sdk')) {
            $flags[] = 'sdk_android_id';
        }

        return [
            'flagged' => count($flags) > 0,
            'flags' => $flags,
            'risk_contribution' => count($flags) * 15,
        ];
    }

    public function generateLivenessChallenge(): array
    {
        $challenges = [
            'blink', 'smile', 'turn_head_left', 'turn_head_right',
            'nod', 'open_mouth', 'raise_eyebrows',
        ];

        shuffle($challenges);

        return [
            'challenge_id' => Str::uuid()->toString(),
            'action' => $challenges[0],
            'alternatives' => array_slice($challenges, 1, 3),
            'timeout_ms' => 10000,
            'min_response_ms' => config('qa_studio.liveness_min_response_ms', 180),
            'created_at' => now()->toISOString(),
        ];
    }

    public function calculateRiskScore(
        string $deviceId,
        ?string $imagePath = null,
        ?string $livenessResponse = null,
        ?array $livenessChallenge = null
    ): int {
        $score = 0;

        if ($imagePath) {
            $forensics = $this->analyzeImage($imagePath);
            if ($forensics['editing_signatures']) {
                $score += 25;
            }
            if ($forensics['synthetic_signatures']) {
                $score += 40;
            }
            if (!$forensics['exif_app1'] && str_contains($forensics['mime_type'] ?? '', 'jpeg')) {
                $score += 10;
            }
        }

        if ($livenessResponse && $livenessChallenge) {
            $responseTime = isset($livenessResponse['response_time_ms'])
                ? (int) $livenessResponse['response_time_ms']
                : 0;

            if ($responseTime > 0 && $responseTime < config('qa_studio.liveness_min_response_ms', 180)) {
                $score += 20;
            }
        }

        $submissionRate = $this->getDeviceSubmissionRate($deviceId);
        if ($submissionRate > config('qa_studio.max_submissions_per_device_per_hour', 100)) {
            $score += 30;
        }

        return min($score, 100);
    }

    public function riskScoreToVerdict(int $score): string
    {
        if ($score >= config('qa_studio.risk_score_threshold_reject', 70)) {
            return 'reject';
        }
        if ($score >= config('qa_studio.risk_score_threshold_review', 40)) {
            return 'review';
        }
        return 'pass';
    }

    protected function getDeviceSubmissionRate(string $deviceId): int
    {
        $key = "device_submissions:{$deviceId}";
        $cache = cache($key, 0);

        if (is_numeric($cache)) {
            return (int) $cache;
        }

        return 0;
    }

    public function incrementDeviceSubmission(string $deviceId): void
    {
        $key = "device_submissions:{$deviceId}";
        $current = cache($key, 0);
        cache()->put($key, is_numeric($current) ? (int) $current + 1 : 1, now()->addHour());
    }
}