<?php

use App\Services\DatabaseConfigService;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    URL::forceRootUrl('http://localhost');
});

function mysqlConfigPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'mysql',
        'host' => 'db.exemple.com',
        'port' => 3306,
        'database' => 'boza',
        'username' => 'dev',
        'password' => 'secret',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ], $overrides);
}

it('active la connexion en ligne lors d’une sauvegarde publique', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('testConnection')
        ->once()
        ->andReturn(['success' => true, 'message' => 'Connexion réussie']);
    $service->shouldReceive('saveConfig')
        ->once()
        ->withArgs(fn (array $config, bool $activate) => $activate === true && $config['type'] === 'mysql')
        ->andReturn(true);
    $service->shouldReceive('getConfig')
        ->once()
        ->andReturn(mysqlConfigPayload(['password' => 'secret', 'connection_active' => true]));

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config', mysqlConfigPayload(['activate' => true]))
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('ne active pas la connexion sans demande explicite', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('testConnection')->never();
    $service->shouldReceive('saveConfig')
        ->once()
        ->withArgs(fn (array $config, bool $activate) => $activate === false)
        ->andReturn(true);
    $service->shouldReceive('getConfig')
        ->once()
        ->andReturn(mysqlConfigPayload(['password' => 'secret', 'connection_active' => false]));

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config', mysqlConfigPayload())
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('refuse l’activation quand la connexion échoue', function () {
    $service = Mockery::mock(DatabaseConfigService::class);
    $service->shouldReceive('testConnection')
        ->once()
        ->andReturn(['success' => false, 'message' => 'Erreur de connexion']);
    $service->shouldReceive('saveConfig')->never();

    $this->app->instance(DatabaseConfigService::class, $service);

    $this->postJson('/api/public/database-config', mysqlConfigPayload(['activate' => true]))
        ->assertStatus(400)
        ->assertJson(['success' => false]);
});
