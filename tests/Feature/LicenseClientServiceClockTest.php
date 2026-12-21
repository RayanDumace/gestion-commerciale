<?php

use App\Services\LicenseClientService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $path = storage_path('app/license_activation.json');
    if (is_file($path)) {
        @unlink($path);
    }
});

afterEach(function (): void {
    Carbon::setTestNow();
    $path = storage_path('app/license_activation.json');
    if (is_file($path)) {
        @unlink($path);
    }
});

it('detecte une date systeme absurde', function (): void {
    Carbon::setTestNow(Carbon::create(2010, 1, 1, 12, 0, 0));

    $service = app(LicenseClientService::class);
    $issue = $service->clockIssue();

    expect($issue)->not->toBeNull();
    expect($issue['reason'])->toBe('clock_invalid');
});

it('detecte un retour en arriere de l horloge', function (): void {
    $path = storage_path('app/license_activation.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, json_encode([
        'device_id' => '11111111-1111-1111-1111-111111111111',
        'last_seen_at' => '2026-12-21T12:00:00+00:00',
    ]));

    Carbon::setTestNow(Carbon::create(2026, 12, 20, 12, 0, 0));

    $service = app(LicenseClientService::class);
    $issue = $service->clockIssue();

    expect($issue)->not->toBeNull();
    expect($issue['reason'])->toBe('clock_rollback');
});

it('accepte une horloge coherente et enregistre last_seen_at', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 21, 12, 0, 0));

    $service = app(LicenseClientService::class);

    expect($service->clockIssue())->toBeNull();

    $service->recordClockSeen();
    $state = json_decode((string) File::get(storage_path('app/license_activation.json')), true);

    expect($state['last_seen_at'] ?? null)->not->toBeNull();
});

it('bloque une licence expiree localement meme si la derniere validation est recente', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 21, 19, 30, 0));

    $path = storage_path('app/license_activation.json');
    File::ensureDirectoryExists(dirname($path));
    File::put($path, json_encode([
        'device_id' => '11111111-1111-1111-1111-111111111111',
        'license_key' => 'AAAA-BBBB-CCCC-DDDD-EEEE',
        'last_successful_validation_at' => '2026-12-21T17:19:00+00:00',
        'last_seen_at' => '2026-12-21T17:19:00+00:00',
        'activation' => [
            'ok' => true,
            'license' => [
                'id' => 'lic-1',
                'type' => 'annual',
                'status' => 'active',
                'is_lifetime' => false,
                'expires_at' => '2026-12-21T18:20:00+00:00',
            ],
        ],
    ]));

    $service = app(LicenseClientService::class);

    expect($service->localLicenseIssue())->not->toBeNull();
    expect($service->localLicenseIssue()['reason'])->toBe('license_expired');

    config()->set('nativephp-internal.running', true);
    $access = $service->checkAccess();
    expect($access['allowed'])->toBeFalse();
    expect($access['reason'])->toBe('license_expired');
});
