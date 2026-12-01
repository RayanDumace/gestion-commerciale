<?php

use App\Http\Controllers\MatierePremiereProduiteController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::create('matieres_premieres', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('nom');
        $table->timestamps();
    });

    Schema::create('ordre_production_m_p_s', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->timestamps();
    });

    Schema::create('matieres_premieres_produites', function (Blueprint $table): void {
        $table->id();
        $table->string('uuid')->nullable();
        $table->string('numero_production');
        $table->unsignedBigInteger('ordre_production_m_p_id')->nullable();
        $table->string('ordre_production_m_p_uuid')->nullable();
        $table->unsignedBigInteger('matiere_premiere_id')->nullable();
        $table->string('matiere_premiere_uuid')->nullable();
        $table->decimal('quantite_produite', 10, 2)->default(0);
        $table->decimal('quantite_prevue', 10, 2)->default(0);
        $table->decimal('cout_total', 10, 2)->nullable();
        $table->decimal('qualite', 5, 2)->nullable();
        $table->string('operateur')->nullable();
        $table->string('statut_qualite')->default('conforme');
        $table->timestamp('date_production');
        $table->softDeletes();
        $table->timestamps();
    });
});

function insererProductionMp(string $numero): void
{
    DB::table('matieres_premieres_produites')->insert([
        'numero_production' => $numero,
        'date_production' => '2026-01-15 08:00:00',
        'statut_qualite' => 'conforme',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

/**
 * @param  array<string, mixed>  $params
 * @return array<string, mixed>
 */
function indexProductionsMp(array $params): array
{
    $requete = Request::create('/api/productions-mp', 'GET', $params);
    app()->instance('request', $requete);

    return app(MatierePremiereProduiteController::class)->index($requete)->getData(true);
}

it('filtre les productions par numero et expose la pagination a la racine', function (): void {
    foreach (range(1, 21) as $index) {
        insererProductionMp('PROD-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT));
    }
    insererProductionMp('TMP-999');

    $payload = indexProductionsMp(['numero_production' => 'PROD-']);

    expect($payload['total'])->toBe(21)
        ->and($payload['per_page'])->toBe(20)
        ->and($payload['last_page'])->toBe(2)
        ->and($payload['data'])->toHaveCount(20)
        ->and(collect($payload['data'])->pluck('numero_production')->every(fn (string $numero): bool => str_starts_with($numero, 'PROD-')))->toBeTrue()
        ->and($payload)->not->toHaveKey('meta');

    $deuxiemePage = indexProductionsMp([
        'numero_production' => 'PROD-',
        'page' => 2,
    ]);

    expect($deuxiemePage['current_page'])->toBe(2)
        ->and($deuxiemePage['data'])->toHaveCount(1);
});
