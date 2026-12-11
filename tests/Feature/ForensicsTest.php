<?php

use App\Services\VerificationForensicsService;

it('validates TD3 MRZ check digits', function () {
    $forensics = app(VerificationForensicsService::class);

    // Valid TD3 MRZ example (I<UTOERIKSSON<<ANNA<MARIA<<<<<<<<<<<<<<<<<<<\nC1234567<6UTO8001012F1203159<<<<<<<<<<<<<<04)
    $mrz = "I<UTOERIKSSON<<ANNA<MARIA<<<<<<<<<<<<<<<<<<<\nC1234567<6UTO8001012F1203159<<<<<<<<<<<<<<04";
    $result = $forensics->validateMRZ($mrz);

    expect($result['type'])->toBe('TD3');
    expect($result['valid'])->toBeTrue();
});

it('validates TD1 MRZ check digits', function () {
    $forensics = app(VerificationForensicsService::class);

    // Valid TD1 MRZ example
    $mrz = "IDUTO<<ERIKSSON<<ANNA<MARIA<<<<<<<<<<\nC1234567<6UTO<<<<<<<<<<<<<<<<<<<\n8001012F1203159<<<<<<<<<<<<<<04";
    $result = $forensics->validateMRZ($mrz);

    expect($result['type'])->toBe('TD1');
});

it('rejects invalid MRZ format', function () {
    $forensics = app(VerificationForensicsService::class);
    $result = $forensics->validateMRZ("invalid");

    expect($result['valid'])->toBeFalse();
    expect($result['error'])->toContain('Invalid MRZ format');
});