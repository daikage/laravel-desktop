<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class QaFixtureService
{
    public const WATERMARK_TEXT = 'QA TEST CARD — NOT A VALID DOCUMENT';

    public const TEMPLATE_TYPES = [
        'verification' => 'QA Verification Card',
        'id_card' => 'Generic QA ID Card',
        'drivers_license' => 'Generic QA Driver\'s License',
        'document' => 'Generic QA Document Page',
    ];

    protected string $fixturesPath;

    public function __construct()
    {
        $this->fixturesPath = config('qa_studio.qa_fixtures_path', storage_path('app/qa-fixtures'));
    }

    public function getTemplates(): array
    {
        return self::TEMPLATE_TYPES;
    }

    public function generateQaFixtureCard(
        string $id = 'QA-000123',
        string $name = 'QA Test User',
        string $type = 'verification',
        string $format = 'svg',
        string $issuedDate = '2026-01-01',
        string $expiryDate = '2030-01-01',
        array $extra = []
    ): string {
        $type = array_key_exists($type, self::TEMPLATE_TYPES) ? $type : 'verification';
        $width = 680;
        $height = 430;

        $dob = (string) ($extra['dob'] ?? '1990-01-15');
        $detail = (string) ($extra['detail'] ?? ($type === 'drivers_license' ? 'Class A, B (Test)' : 'QA Sandbox Group'));
        $accent = $this->sanitizeHexColor($extra['accent_color'] ?? match ($type) {
            'id_card' => '#1e3a8a',
            'drivers_license' => '#0f766e',
            'document' => '#334155',
            default => '#1a3c5a',
        });

        $safeId = $this->esc($id);
        $safeName = $this->esc($name);
        $safeTitle = $this->esc(self::TEMPLATE_TYPES[$type]);
        $safeIssued = $this->esc($issuedDate);
        $safeExpiry = $this->esc($expiryDate);
        $safeDob = $this->esc($dob);
        $safeDetail = $this->esc($detail);
        $watermarkText = self::WATERMARK_TEXT;

        $extraFieldLabel = match ($type) {
            'drivers_license' => 'Test Classes:',
            'document' => 'Doc Category:',
            'id_card' => 'QA Division:',
            default => 'Fixture Type:',
        };

        $portraitBlock = '';
        if (in_array($type, ['id_card', 'drivers_license', 'document'], true)) {
            $portraitBlock = '
    <rect x="28" y="92" width="136" height="172" rx="6" fill="#e2e8f0" stroke="#94a3b8" stroke-width="1.5"/>
    <circle cx="96" cy="148" r="30" fill="#94a3b8"/>
    <path d="M52 246 C52 204, 140 204, 140 246 Z" fill="#94a3b8"/>
    <text x="96" y="258" text-anchor="middle" font-family="Arial, sans-serif" font-size="10" font-weight="bold" fill="#475569">QA SAMPLE PHOTO</text>';
        }

        $textX = $portraitBlock !== '' ? 188 : 30;

        $bottomRibbon = $type === 'document'
            ? '<rect x="28" y="318" width="624" height="44" rx="4" fill="#f8fafc" stroke="#cbd5e1"/>
    <text x="42" y="344" font-family="Consolas, monospace" font-size="13" fill="#475569">QA-SANDBOX&lt;&lt;SYNTHETIC&lt;&lt;DOCUMENT&lt;&lt;NOT-A-VALID-MRZ&lt;&lt;TEST</text>'
            : '<rect x="28" y="318" width="624" height="36" rx="4" fill="#fef2f2" stroke="#fecaca"/>
    <text x="42" y="341" font-family="Arial, sans-serif" font-size="13" font-weight="bold" fill="#dc2626">STATUS: QA TEST CARD — NOT A VALID DOCUMENT (NO COUNTRY / NON-OFFICIAL)</text>';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">
    <defs>
        <linearGradient id="bgGrad" x1="0%%" y1="0%%" x2="100%%" y2="100%%">
            <stop offset="0%%" style="stop-color:#f8fafc;stop-opacity:1" />
            <stop offset="100%%" style="stop-color:#dbe4ee;stop-opacity:1" />
        </linearGradient>
    </defs>
    <rect width="%d" height="%d" fill="url(#bgGrad)" stroke="#334155" stroke-width="2" rx="10"/>
    <rect x="10" y="10" width="%d" height="%d" fill="none" stroke="%s" stroke-width="2" rx="6" stroke-dasharray="8,4"/>
    <rect x="0" y="0" width="%d" height="66" fill="%s" rx="10"/>
    <rect x="0" y="50" width="%d" height="16" fill="%s"/>
    <text x="24" y="32" font-family="Arial, sans-serif" font-size="17" font-weight="bold" fill="#ffffff">%s — SYNTHETIC QA SANDBOX</text>
    <text x="24" y="53" font-family="Arial, sans-serif" font-size="11" fill="#e2e8f0">Generic Non-Country Placeholder · UI Layout &amp; OCR Pipeline Testing Only</text>%s
    <text x="%d" y="114" font-family="Arial, sans-serif" font-size="15" fill="#0f172a"><tspan font-weight="bold">Reference ID:</tspan> %s</text>
    <text x="%d" y="146" font-family="Arial, sans-serif" font-size="15" fill="#0f172a"><tspan font-weight="bold">Sample Name:</tspan> %s</text>
    <text x="%d" y="178" font-family="Arial, sans-serif" font-size="15" fill="#0f172a"><tspan font-weight="bold">Sample DOB:</tspan> %s</text>
    <text x="%d" y="210" font-family="Arial, sans-serif" font-size="15" fill="#0f172a"><tspan font-weight="bold">%s</tspan> %s</text>
    <text x="%d" y="242" font-family="Arial, sans-serif" font-size="14" fill="#334155"><tspan font-weight="bold">Test Dates:</tspan> Issued %s · Expires %s</text>
    <text x="%d" y="274" font-family="Arial, sans-serif" font-size="13" font-weight="bold" fill="#dc2626">Jurisdiction: NONE (FICTIONAL QA TEST ASSET)</text>
    %s
    <text x="28" y="398" font-family="Arial, sans-serif" font-size="11" fill="#475569">Generated by QA Studio — Permanently watermarked synthetic fixture for QA testing only</text>
    <g transform="rotate(-22 340 215)" opacity="0.27">
        <text x="40" y="140" font-family="Arial, sans-serif" font-size="25" font-weight="bold" fill="#dc2626">%s</text>
        <text x="15" y="230" font-family="Arial, sans-serif" font-size="25" font-weight="bold" fill="#dc2626">%s</text>
        <text x="55" y="320" font-family="Arial, sans-serif" font-size="25" font-weight="bold" fill="#dc2626">%s</text>
    </g>
</svg>',
            $width, $height, $width, $height,
            $width, $height,
            $width - 20, $height - 20, $accent,
            $width, $accent,
            $width, $accent,
            $safeTitle,
            $portraitBlock,
            $textX, $safeId,
            $textX, $safeName,
            $textX, $safeDob,
            $textX, $extraFieldLabel, $safeDetail,
            $textX, $safeIssued, $safeExpiry,
            $textX,
            $bottomRibbon,
            $watermarkText, $watermarkText, $watermarkText
        );
    }

    public function renderRasterFixture(
        string $id = 'QA-000123',
        string $name = 'QA Test User',
        string $type = 'verification',
        string $format = 'png',
        ?string $outputName = null,
        string $issuedDate = '2026-01-01',
        string $expiryDate = '2030-01-01',
        array $extra = []
    ): string {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('PHP GD extension (ext-gd) is required to render PNG/JPEG fixtures.');
        }

        $type = array_key_exists($type, self::TEMPLATE_TYPES) ? $type : 'verification';
        $format = strtolower($format) === 'jpg' ? 'jpeg' : strtolower($format);
        if (!in_array($format, ['png', 'jpeg'], true)) {
            throw new \InvalidArgumentException("Unsupported raster format: {$format}");
        }

        $dob = (string) ($extra['dob'] ?? '1990-01-15');
        $detail = (string) ($extra['detail'] ?? ($type === 'drivers_license' ? 'Class A, B (Test)' : 'QA Sandbox Group'));

        $width = 680;
        $height = 430;
        $image = imagecreatetruecolor($width, $height);

        $bgColor = imagecolorallocate($image, 240, 244, 248);
        $headerColor = match ($type) {
            'id_card' => imagecolorallocate($image, 30, 58, 138),
            'drivers_license' => imagecolorallocate($image, 15, 118, 110),
            'document' => imagecolorallocate($image, 51, 65, 85),
            default => imagecolorallocate($image, 26, 60, 90),
        };
        $whiteColor = imagecolorallocate($image, 255, 255, 255);
        $textColor = imagecolorallocate($image, 15, 23, 42);
        $mutedColor = imagecolorallocate($image, 71, 85, 105);
        $redColor = imagecolorallocate($image, 220, 38, 38);
        $boxBg = imagecolorallocate($image, 226, 232, 240);

        imagefill($image, 0, 0, $bgColor);
        imagerectangle($image, 10, 10, $width - 11, $height - 11, $headerColor);
        imagefilledrectangle($image, 0, 0, $width, 66, $headerColor);

        imagestring($image, 5, 20, 16, self::TEMPLATE_TYPES[$type] . ' - SYNTHETIC QA SANDBOX', $whiteColor);
        imagestring($image, 2, 20, 42, 'Generic Non-Country Placeholder - UI & OCR Testing Only', $whiteColor);

        $textX = 30;
        if (in_array($type, ['id_card', 'drivers_license', 'document'], true)) {
            imagefilledrectangle($image, 28, 92, 164, 264, $boxBg);
            imagerectangle($image, 28, 92, 164, 264, $mutedColor);
            imagefilledellipse($image, 96, 150, 54, 54, $mutedColor);
            imagefilledarc($image, 96, 242, 86, 70, 180, 360, $mutedColor, IMG_ARC_PIE);
            imagestring($image, 2, 48, 248, 'QA SAMPLE PHOTO', $textColor);
            $textX = 188;
        }

        imagestring($image, 5, $textX, 102, "Reference ID: {$id}", $textColor);
        imagestring($image, 5, $textX, 134, "Sample Name: {$name}", $textColor);
        imagestring($image, 4, $textX, 166, "Sample DOB: {$dob}", $textColor);
        imagestring($image, 4, $textX, 198, "Details: {$detail}", $textColor);
        imagestring($image, 4, $textX, 230, "Test Dates: {$issuedDate} to {$expiryDate}", $mutedColor);
        imagestring($image, 4, $textX, 262, 'Jurisdiction: NONE (FICTIONAL QA ASSET)', $redColor);
        imagestring($image, 4, 28, 330, 'STATUS: QA TEST CARD - NOT A VALID DOCUMENT', $redColor);
        imagestring($image, 2, 28, 396, 'Generated by QA Studio - Synthetic non-government fixture for QA testing only', $mutedColor);

        $this->stampDiagonalWatermark($image, $width, $height);

        $ext = $format === 'jpeg' ? 'jpg' : 'png';
        $outputName = $outputName ?: uniqid('qa_fixture_', true) . '.' . $ext;
        $outputPath = $this->fixturesPath . DIRECTORY_SEPARATOR . basename($outputName);

        if (!is_dir($this->fixturesPath)) {
            @mkdir($this->fixturesPath, 0755, true);
        }

        if ($format === 'jpeg') {
            imagejpeg($image, $outputPath, 92);
        } else {
            imagepng($image, $outputPath);
        }
        imagedestroy($image);

        Log::info('QA raster fixture generated', ['path' => $outputPath, 'format' => $format, 'type' => $type]);

        return $outputPath;
    }

    public function renderPngFixture(
        string $id = 'QA-000123',
        string $name = 'QA Test User',
        string $type = 'verification',
        ?string $outputName = null
    ): string {
        return $this->renderRasterFixture($id, $name, $type, 'png', $outputName);
    }

    public function recordFixtureMetadata(string $filename, string $fixtureId, string $type, string $content = ''): void
    {
        if (!Schema::hasTable('qa_studio_fixtures')) {
            return;
        }

        DB::table('qa_studio_fixtures')->insert([
            'name' => $filename,
            'fixture_id' => $fixtureId,
            'type' => $type,
            'svg_content' => $content,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function stampDiagonalWatermark(\GdImage $canvas, int $width, int $height): void
    {
        $stampW = 420;
        $stampH = 40;
        $stamp = imagecreatetruecolor($stampW, $stampH);
        imagealphablending($stamp, false);
        imagesavealpha($stamp, true);
        $transparent = imagecolorallocatealpha($stamp, 255, 255, 255, 127);
        imagefilledrectangle($stamp, 0, 0, $stampW, $stampH, $transparent);

        $wmColor = imagecolorallocatealpha($stamp, 220, 38, 38, 70);
        imagestring($stamp, 5, 10, 12, 'QA TEST CARD - NOT A VALID DOCUMENT', $wmColor);

        $rotated = imagerotate($stamp, 22, $transparent);
        imagedestroy($stamp);

        if ($rotated === false) {
            return;
        }

        imagealphablending($canvas, true);
        $rotW = imagesx($rotated);
        $rotH = imagesy($rotated);

        for ($y = -40; $y < $height; $y += 130) {
            for ($x = -40; $x < $width; $x += 340) {
                imagecopy($canvas, $rotated, $x, $y, 0, 0, $rotW, $rotH);
            }
        }

        imagedestroy($rotated);
    }

    protected function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    protected function sanitizeHexColor(string $color): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#1a3c5a';
    }

    public function saveFixture(string $content, string $path): bool
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        return (bool) file_put_contents($path, $content);
    }

    public function listFixtures(): array
    {
        if (!is_dir($this->fixturesPath)) {
            return [];
        }

        $files = scandir($this->fixturesPath);
        $fixtures = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitkeep') {
                continue;
            }

            $filePath = $this->fixturesPath . DIRECTORY_SEPARATOR . $file;
            if (!is_file($filePath)) {
                continue;
            }

            $fixtures[] = [
                'name' => $file,
                'path' => $filePath,
                'size' => filesize($filePath),
                'created' => date('Y-m-d H:i:s', filectime($filePath)),
                'download_url' => '/api/fixtures/download/' . urlencode($file),
            ];
        }

        usort($fixtures, fn ($a, $b) => $b['created'] <=> $a['created']);

        return $fixtures;
    }

    public function getFixturePath(string $filename): ?string
    {
        $filePath = $this->fixturesPath . DIRECTORY_SEPARATOR . basename($filename);

        return is_file($filePath) ? $filePath : null;
    }

    public function deleteFixture(string $filename): bool
    {
        $filePath = $this->getFixturePath($filename);

        if ($filePath) {
            if (Schema::hasTable('qa_studio_fixtures')) {
                DB::table('qa_studio_fixtures')->where('name', basename($filename))->delete();
            }

            return unlink($filePath);
        }

        return false;
    }
}
