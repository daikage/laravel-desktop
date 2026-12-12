<?php

use App\Models\User;
use App\Models\VerificationSession;
use App\Models\VideoJob;
use App\Services\FalAiVideoService;
use App\Services\SumsubService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers, logs in, updates contact profile, and logs out', function () {
    $reg = $this->postJson('/api/auth/register', [
        'name' => 'Alice Tester',
        'email' => 'alice@example.com',
        'phone' => '+15550100',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
    ]);

    $reg->assertStatus(201)->assertJsonPath('user.email', 'alice@example.com');
    $token = $reg->json('token');

    $this->withToken($token)
        ->patchJson('/api/auth/profile', [
            'name' => 'Alice Updated',
            'phone' => '+15550199',
        ])
        ->assertStatus(200)
        ->assertJsonPath('user.phone', '+15550199');

    $this->withToken($token)->postJson('/api/auth/logout')->assertStatus(200);
});

it('handles KYC session creation, consent enforcement, and signed webhook status updates', function () {
    $user = User::create([
        'name' => 'Bob KYC',
        'email' => 'bob@example.com',
        'password' => bcrypt('secret1234'),
        'role' => User::ROLE_USER,
    ]);

    $mockSumsub = Mockery::mock(SumsubService::class)->makePartial();
    $mockSumsub->shouldReceive('createApplicant')->once()->andReturn([
        'success' => true,
        'applicant_id' => 'app_12345',
    ]);
    $mockSumsub->shouldReceive('generateAccessToken')->once()->andReturn([
        'success' => true,
        'token' => 'sdk_tok_abc',
    ]);
    $this->app->instance(SumsubService::class, $mockSumsub);

    // Rejects explicit unconsented start
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/kyc/session', ['consent_confirmed' => false])
        ->assertStatus(422);

    $res = $this->actingAs($user, 'sanctum')
        ->postJson('/api/kyc/session', ['consent_confirmed' => true]);

    $res->assertStatus(200)
        ->assertJsonPath('sdk_token', 'sdk_tok_abc')
        ->assertJsonPath('session.applicant_id', 'app_12345');

    // Simulate signed webhook update
    config(['services.sumsub.webhook_secret' => 'wh_secret_123']);
    $payload = json_encode([
        'applicantId' => 'app_12345',
        'inspectionId' => 'insp_999',
        'reviewResult' => ['reviewAnswer' => 'GREEN'],
    ]);
    $sig = hash_hmac('sha256', $payload, 'wh_secret_123');

    $this->call('POST', '/api/kyc/webhook', [], [], [], [
        'HTTP_X_PAYLOAD_DIGEST' => $sig,
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertStatus(200);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/kyc/status')
        ->assertStatus(200)
        ->assertJsonPath('session.status', VerificationSession::STATUS_APPROVED)
        ->assertJsonPath('session.provider_reference_id', 'insp_999');
});

it('requires image ownership consent and polls AI video jobs into AI-labelled gallery', function () {
    $user = User::create([
        'name' => 'Carol Creator',
        'email' => 'carol@example.com',
        'password' => bcrypt('secret1234'),
        'role' => User::ROLE_USER,
    ]);

    $mockFal = Mockery::mock(FalAiVideoService::class);
    $mockFal->shouldReceive('submitJob')->once()->andReturn([
        'success' => true,
        'provider_job_id' => 'fal_req_001',
        'status' => 'processing',
    ]);
    $mockFal->shouldReceive('pollStatus')->with('fal_req_001')->once()->andReturn([
        'success' => true,
        'status' => 'completed',
        'output_url' => 'https://cdn.example.com/generated.mp4',
    ]);
    $this->app->instance(FalAiVideoService::class, $mockFal);

    // Must confirm ownership consent
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/video/jobs', [
            'image_url' => 'https://example.com/photo.jpg',
            'prompt' => 'Gentle smile',
            'motion_preset' => 'portrait',
            'consent_confirmed' => false,
        ])->assertStatus(422);

    $create = $this->actingAs($user, 'sanctum')
        ->postJson('/api/video/jobs', [
            'image_url' => 'https://example.com/photo.jpg',
            'prompt' => 'Gentle smile',
            'motion_preset' => 'portrait',
            'consent_confirmed' => true,
        ]);

    $create->assertStatus(200)
        ->assertJsonPath('job.status', 'processing')
        ->assertJsonPath('job.ai_generated', true);

    $jobId = $create->json('job.id');

    $this->actingAs($user, 'sanctum')
        ->getJson("/api/video/jobs/{$jobId}")
        ->assertStatus(200)
        ->assertJsonPath('job.status', VideoJob::STATUS_COMPLETED)
        ->assertJsonPath('job.output_url', 'https://cdn.example.com/generated.mp4');

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/video/gallery')
        ->assertStatus(200)
        ->assertJsonPath('gallery.0.ai_generated', true);
});

it('enforces admin authorization and returns filtered admin stats, records, and activity', function () {
    $regular = User::create([
        'name' => 'Regular User',
        'email' => 'reg@example.com',
        'password' => bcrypt('secret1234'),
        'role' => User::ROLE_USER,
    ]);

    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'adm@example.com',
        'password' => bcrypt('secret1234'),
        'role' => User::ROLE_ADMIN,
    ]);

    $this->actingAs($regular, 'sanctum')
        ->getJson('/api/admin/stats')
        ->assertStatus(403);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/stats')
        ->assertStatus(200)
        ->assertJsonStructure(['success', 'stats' => ['users', 'pending_verifications', 'completed_videos']]);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/activity')
        ->assertStatus(200)
        ->assertJsonStructure(['success', 'activity']);
});
