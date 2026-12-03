<?php

use App\Services\DatabaseConfigService;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    URL::forceRootUrl('http://localhost');
});

function switchConfigPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'sqlite',
        'host' => 'db.exemple.com',
        'port' => 3306,
        'database' => 'boza',
        'username' => 'dev',
        'password' => 'secret',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'connection_active' => false,
    ], $overrides);
}

it('refuse le passage en ligne quand aucun paramètre n’est enregistré', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('getConfig')->once()->andReturn([
        'type' => 'sqlite',
        'host' => null,
        'port' => null,
        'database' => null,
        'username' => null,
        'password' => '',
    ]);
    $service->shouldReceive('testConnection')->never();
    $service->shouldReceive('saveConfig')->never();

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config/switch-to-online')
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'code' => 'no_online_config',
            'message' => 'Aucune instance en ligne configurée.',
        ]);
});

it('réutilise les paramètres enregistrés pour passer en ligne', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('getConfig')->once()->andReturn(switchConfigPayload());
    $service->shouldReceive('testConnection')
        ->once()
        ->withArgs(fn (array $config, bool $strict) => $strict === true && $config['type'] === 'mysql')
        ->andReturn(['success' => true, 'message' => 'Connexion réussie']);
    $service->shouldReceive('saveConfig')
        ->once()
        ->withArgs(fn (array $config, bool $activate) => $activate === true && $config['type'] === 'mysql')
        ->andReturn(true);

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config/switch-to-online')
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('conserve les paramètres en ligne lors du passage hors ligne', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('getConfig')->once()->andReturn(switchConfigPayload(['connection_active' => true]));
    $service->shouldReceive('saveConfig')
        ->once()
        ->withArgs(
            fn (array $config, bool $activate) => $activate === false
                && $config['type'] === 'sqlite'
                && $config['host'] === 'db.exemple.com'
                && $config['database'] === 'boza'
                && $config['username'] === 'dev'
        )
        ->andReturn(true);

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config/switch-to-offline')
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('signale un échec de connexion sans modifier la configuration', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('getConfig')->once()->andReturn(switchConfigPayload());
    $service->shouldReceive('testConnection')
        ->once()
        ->andReturn(['success' => false, 'message' => 'Erreur de connexion']);
    $service->shouldReceive('saveConfig')->never();

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config/switch-to-online')
        ->assertStatus(400)
        ->assertJson([
            'success' => false,
            'code' => 'connection_failed',
        ]);
});
