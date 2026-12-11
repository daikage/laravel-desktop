<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\VerificationForensicsService;

uses(RefreshDatabase::class);

it('can generate a liveness challenge', function () {
    $forensics = app(VerificationForensicsService::class);
    $challenge = $forensics->generateLivenessChallenge();

    expect($challenge)->toHaveKey('challenge_id');
    expect($challenge)->toHaveKey('action');
    expect($challenge)->toHaveKey('min_response_ms');
    expect($challenge['min_response_ms'])->toBe(180);
});

it('can calculate risk score and return verdict', function () {
    $forensics = app(VerificationForensicsService::class);
    $score = $forensics->calculateRiskScore('device-001');
    $verdict = $forensics->riskScoreToVerdict($score);

    expect($score)->toBeGreaterThanOrEqual(0);
    expect($score)->toBeLessThanOrEqual(100);
    expect(in_array($verdict, ['pass', 'review', 'reject']))->toBeTrue();
});

it('returns pass verdict for low risk score', function () {
    $forensics = app(VerificationForensicsService::class);
    $verdict = $forensics->riskScoreToVerdict(30);
    expect($verdict)->toBe('pass');
});

it('returns reject verdict for high risk score', function () {
    $forensics = app(VerificationForensicsService::class);
    $verdict = $forensics->riskScoreToVerdict(85);
    expect($verdict)->toBe('reject');
});