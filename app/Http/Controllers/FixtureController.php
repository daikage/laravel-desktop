<?php

namespace App\Http\Controllers;

use App\Services\QaFixtureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FixtureController extends Controller
{
    protected QaFixtureService $fixtures;

    public function __construct(QaFixtureService $fixtures)
    {
        $this->fixtures = $fixtures;
    }

    public function templates(): JsonResponse
    {
        return response()->json($this->fixtures->getTemplates());
    }

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'sometimes|string|max:50',
            'name' => 'sometimes|string|max:100',
            'type' => 'sometimes|string|in:verification,id_card,drivers_license,passport_id,document',
            'format' => 'sometimes|string|in:svg,png,jpeg,jpg',
            'dob' => 'sometimes|string|max:20',
            'detail' => 'sometimes|string|max:100',
            'accent_color' => 'sometimes|string|max:20',
            'issued_date' => 'sometimes|string|max:20',
            'expiry_date' => 'sometimes|string|max:20',
        ]);

        $id = $validated['id'] ?? 'QA-000123';
        $name = $validated['name'] ?? 'QA Test User';
        $type = $validated['type'] ?? 'verification';
        $format = strtolower($validated['format'] ?? 'svg');
        $issued = $validated['issued_date'] ?? '2026-01-01';
        $expiry = $validated['expiry_date'] ?? '2030-01-01';
        $extra = [
            'dob' => $validated['dob'] ?? '1990-01-15',
            'detail' => $validated['detail'] ?? null,
            'accent_color' => $validated['accent_color'] ?? null,
        ];

        if (in_array($format, ['png', 'jpeg', 'jpg'], true)) {
            try {
                $path = $this->fixtures->renderRasterFixture($id, $name, $type, $format, null, $issued, $expiry, $extra);
                $filename = basename($path);
                $this->fixtures->recordFixtureMetadata($filename, $id, $type);

                return response()->json([
                    'success' => true,
                    'format' => $format === 'jpg' ? 'jpeg' : $format,
                    'type' => $type,
                    'filename' => $filename,
                    'path' => $path,
                    'download_url' => '/api/fixtures/download/' . urlencode($filename),
                    'note' => QaFixtureService::WATERMARK_TEXT,
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        $svg = $this->fixtures->generateQaFixtureCard($id, $name, $type, 'svg', $issued, $expiry, $extra);
        $filename = 'qa_' . $type . '_' . uniqid('', true) . '.svg';
        $path = storage_path('app/qa-fixtures/' . $filename);
        $this->fixtures->saveFixture($svg, $path);
        $this->fixtures->recordFixtureMetadata($filename, $id, $type, $svg);

        return response()->json([
            'success' => true,
            'format' => 'svg',
            'type' => $type,
            'filename' => $filename,
            'path' => $path,
            'download_url' => '/api/fixtures/download/' . urlencode($filename),
            'svg' => $svg,
            'note' => QaFixtureService::WATERMARK_TEXT,
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json($this->fixtures->listFixtures());
    }

    public function download(string $filename): BinaryFileResponse|JsonResponse
    {
        $path = $this->fixtures->getFixturePath($filename);
        if (!$path) {
            return response()->json(['error' => 'Fixture not found'], 404);
        }

        return response()->download($path);
    }

    public function destroy(string $filename): JsonResponse
    {
        $deleted = $this->fixtures->deleteFixture($filename);

        return response()->json([
            'success' => $deleted,
        ], $deleted ? 200 : 404);
    }
}
