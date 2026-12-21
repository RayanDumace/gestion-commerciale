<?php

use App\Models\License;
use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeLicense(array $overrides = []): array
{
    /** @var LicenseService $service */
    $service = app(LicenseService::class);

    return $service->createLicense(array_merge([
        'customer_name' => 'Client Test',
        'customer_phone' => '690000000',
        'customer_email' => 'client@example.com',
        'company_name' => 'Societe Test',
        'type' => 'lifetime',
        'max_devices' => 1,
        'status' => 'active',
    ], $overrides));
}

it('active une licence sur un appareil', function (): void {
    $created = makeLicense();

    $response = $this->postJson('/api/license/activate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-1',
        'device_name' => 'PC-CAISSE',
        'os_username' => 'user1',
        'os_name' => 'Windows',
        'os_version' => '10',
        'app_version' => '1.1.5',
    ]);

    $response->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('license.type', 'lifetime');

    $this->assertDatabaseHas('license_activations', [
        'license_id' => $created['license']->id,
        'device_name' => 'PC-CAISSE',
        'os_username' => 'user1',
        'status' => 'active',
    ]);
});

it('rejette une clé invalide', function (): void {
    $this->postJson('/api/license/activate', [
        'license_key' => 'MAUVAISE-CLE',
        'device_id' => 'device-1',
    ])->assertStatus(422)->assertJsonPath('ok', false);
});

it('valide une activation existante et marque les signaux suspects', function (): void {
    $created = makeLicense();

    $this->postJson('/api/license/activate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-1',
        'device_name' => 'PC-1',
        'os_username' => 'alice',
        'os_name' => 'Windows',
    ])->assertOk();

    $this->postJson('/api/license/validate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-1',
        'device_name' => 'PC-2',
        'os_username' => 'bob',
        'os_name' => 'Linux',
    ])->assertOk()
        ->assertJsonPath('ok', true);

    $activation = $created['license']->activations()->first();
    expect($activation->is_suspect)->toBeTrue();
    expect($activation->suspect_reason)->toContain('nom de machine différent');
});

it('bloque une activation au-delà du nombre de postes', function (): void {
    $created = makeLicense(['max_devices' => 1]);

    $this->postJson('/api/license/activate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-1',
    ])->assertOk();

    $this->postJson('/api/license/activate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-2',
    ])->assertStatus(422)
        ->assertJsonPath('ok', false);
});

it('refuse une licence révoquée', function (): void {
    $created = makeLicense();
    $created['license']->update(['status' => 'revoked']);

    $this->postJson('/api/license/activate', [
        'license_key' => $created['plain_key'],
        'device_id' => 'device-1',
    ])->assertStatus(422)->assertJsonPath('ok', false);
});

it('enregistre une demande de licence en attente avec clé générée', function (): void {
    $this->postJson('/api/license/request', [
        'company_name' => 'ACME SARL',
        'customer_name' => 'Jean Dupont',
        'customer_phone' => '690000000',
        'customer_whatsapp' => '690000000',
        'customer_email' => 'jean@example.com',
        'customer_city' => 'Douala',
        'customer_address' => 'Akwa',
        'notes' => '2 postes',
    ])->assertOk()->assertJsonPath('ok', true);

    $license = License::query()->first();
    expect($license)->not->toBeNull();
    expect($license->status)->toBe('pending');
    expect($license->company_name)->toBe('ACME SARL');
    expect($license->key_encrypted)->not->toBeEmpty();
});

it('affiche la page d’activation de licence', function (): void {
    $this->withoutVite();

    $this->get('/activation-licence')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('LicenseActivation')
            ->has('status')
            ->where('status.grace_days', 7)
        );
});

it('expose le lien des conditions d’utilisation', function (): void {
    $this->getJson('/conditions-utilisation')
        ->assertOk()
        ->assertJsonPath('url', 'https://exceltax.org/digi-360/licence');
});

it('exige l’acceptation des conditions d’utilisation', function (): void {
    $this->from('/activation-licence')
        ->post('/activation-licence', [
            'license_key' => 'AAAA-BBBB-CCCC-DDDD-EEEE',
            'accepted_terms' => false,
        ])
        ->assertSessionHasErrors('accepted_terms');

    $this->from('/activation-licence')
        ->post('/activation-licence/demande', [
            'company_name' => 'ACME SARL',
            'customer_name' => 'Jean Dupont',
            'customer_phone' => '690000000',
            'accepted_terms' => false,
        ])
        ->assertSessionHasErrors('accepted_terms');
});
