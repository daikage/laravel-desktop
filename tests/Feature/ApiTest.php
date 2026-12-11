<?php

it('can access health endpoint', function () {
    $response = $this->get('/api/health');

    $response->assertStatus(200);
    $response->assertJson([
        'status' => 'ok',
    ]);
});

it('can generate liveness challenge via API', function () {
    $response = $this->post('/api/liveness/challenge');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'challenge' => [
            'challenge_id',
            'action',
            'min_response_ms',
        ],
        'expires_at',
    ]);
});