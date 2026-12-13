<?php

use App\Models\User;
use App\Services\QaFixtureService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects unauthenticated dashboard requests and renders when signed in', function () {
    $this->get('/dashboard')->assertRedirect('/login');

    $user = User::create([
        'name' => 'Admin Test',
        'email' => 'admin-test@example.com',
        'password' => bcrypt('password123'),
        'role' => User::ROLE_ADMIN,
    ]);

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertStatus(200);
    $response->assertSee('Admin Dashboard');
    $response->assertSee('QA IDs');
});

it('lists generic non-country fixture templates', function () {
    $response = $this->getJson('/api/fixtures/templates');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'verification',
        'id_card',
        'drivers_license',
        'passport_id',
        'document',
    ]);
});

it('generates watermarked non-country QA ID, drivers license, and document SVG fixtures', function (string $type) {
    $response = $this->postJson('/api/fixtures/generate', [
        'id' => 'QA-TEST-999',
        'name' => 'Alex Sandbox',
        'type' => $type,
        'format' => 'svg',
        'dob' => '1992-05-10',
        'detail' => 'Class B Test',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'format' => 'svg',
        'type' => $type,
        'note' => QaFixtureService::WATERMARK_TEXT,
    ]);

    $svg = $response->json('svg');
    expect($svg)->toContain(QaFixtureService::WATERMARK_TEXT);
    expect($svg)->toContain('Jurisdiction: NONE (FICTIONAL QA TEST ASSET)');
    expect($svg)->toContain('QA-TEST-999');

    $filename = $response->json('filename');
    $this->deleteJson('/api/fixtures/' . urlencode($filename))->assertStatus(200);
})->with(['verification', 'id_card', 'drivers_license', 'passport_id', 'document']);

it('exposes devices configs, snapshots, video doctor, and settings endpoints', function () {
    $this->getJson('/api/devices/configs')
        ->assertStatus(200)
        ->assertJsonFragment(['pixel_api35_qa.json']);

    $this->getJson('/api/devices/snapshots')
        ->assertStatus(200)
        ->assertJsonStructure(['apks', 'snapshots']);

    $this->getJson('/api/video/doctor')
        ->assertStatus(200)
        ->assertJsonStructure(['ffmpeg_ok', 'ffmpeg_path', 'renders_path']);

    $this->getJson('/api/video/history')
        ->assertStatus(200);

    $this->postJson('/api/settings', [
        'adb' => 'adb',
        'emulator' => 'emulator',
        'ffmpeg' => 'ffmpeg',
    ])->assertStatus(200)->assertJson(['success' => true]);

    $this->getJson('/api/settings/doctor')
        ->assertStatus(200)
        ->assertJsonStructure(['php', 'node', 'adb', 'emulator', 'ffmpeg', 'android_home']);
});
