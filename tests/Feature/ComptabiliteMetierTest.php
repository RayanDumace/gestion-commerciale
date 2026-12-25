<?php

use App\Models\User;
use App\Services\EcritureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('comptabilise les dotations d immobilisation', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $immo = $this->postJson('/comptabilite/dimensions/immobilisations', [
        'code' => 'IMO001', 'libelle' => 'Serveur', 'compte_immobilisation' => '244000', 'compte_amortissement' => '284400', 'compte_dotation' => '681300',
        'date_acquisition' => '2026-01-01', 'date_mise_en_service' => '2026-01-01', 'valeur_brute' => 1200, 'valeur_residuelle' => 0, 'duree_mois' => 12,
    ])->assertCreated()->json('data');

    $this->postJson('/comptabilite/dimensions/immobilisations/comptabiliser-dotation', ['date' => '2026-12-31'])
        ->assertOk()
        ->assertJsonPath('data.comptabilises', 12);

    expect(DB::table('amortissements_immobilisations')->where('statut', 'comptabilise')->count())->toBe(12);
    expect(DB::table('ecritures_comptables')->where('type_source', 'amortissement_immobilisation')->count())->toBe(12);
});

it('refuse un lettrage non équilibré et accepte un lettrage équilibré', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $service = app(EcritureService::class);
    $r1 = $service->enregistrerLot([['date' => '2026-01-01', 'libelle' => 'Facture', 'journal_code' => 'VTE', 'lignes' => [
        ['compte' => '411000', 'compte_collectif' => '411', 'auxiliaire_code' => 'CL1', 'libelle' => 'Client', 'debit' => 100, 'credit' => 0],
        ['compte' => '707000', 'libelle' => 'Vente', 'debit' => 0, 'credit' => 100],
    ]]]);
    $r2 = $service->enregistrerLot([['date' => '2026-01-02', 'libelle' => 'Règlement', 'journal_code' => 'BQ', 'lignes' => [
        ['compte' => '521000', 'libelle' => 'Banque', 'debit' => 100, 'credit' => 0],
        ['compte' => '411000', 'compte_collectif' => '411', 'auxiliaire_code' => 'CL1', 'libelle' => 'Client', 'debit' => 0, 'credit' => 100],
    ]]]);

    $ids = DB::table('lignes_ecritures')->whereIn('ecriture_id', [$r1[0]['id'], $r2[0]['id']])->where('compte', 'like', '411%')->pluck('id')->all();

    $this->postJson('/comptabilite/dimensions/lettrage', ['ligne_ids' => [$ids[0]]])->assertStatus(422);
    $this->postJson('/comptabilite/dimensions/lettrage', ['ligne_ids' => $ids, 'code' => 'A'])->assertOk();
    expect(DB::table('lignes_ecritures')->whereNotNull('lettrage_uuid')->count())->toBe(2);
});
