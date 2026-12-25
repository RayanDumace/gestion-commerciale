<?php

use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\JournalComptable;
use App\Models\PeriodeComptable;
use App\Services\EcritureService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ecritureTest(array $surcharges = []): array
{
    return array_merge([
        'numero' => 'SOURCE-1',
        'date' => '2026-01-15',
        'libelle' => 'Vente de marchandises',
        'journal_code' => 'VTE',
        'piece_uuid' => '11111111-1111-4111-8111-111111111111',
        'source_uuid' => '22222222-2222-4222-8222-222222222222',
        'lignes' => [
            ['compte' => '411', 'libelle' => 'Client', 'debit' => 1192.5, 'credit' => 0],
            ['compte' => '701', 'libelle' => 'Vente', 'debit' => 0, 'credit' => 1000],
            ['compte' => '4431', 'libelle' => 'TVA collectée', 'debit' => 0, 'credit' => 192.5],
        ],
    ], $surcharges);
}

it('enregistre une écriture avec journal, exercice, période, numérotation, hash et UUID', function (): void {
    $resultat = app(EcritureService::class)->enregistrerLot([ecritureTest()], null, 'facture_vente_direct', 42);

    $ecriture = EcritureComptable::query()->with('lignes')->findOrFail($resultat[0]['id']);

    expect($ecriture->numero)->toBe('VTE-2026-000001')
        ->and($ecriture->numero_sequence)->toBe(1)
        ->and($ecriture->statut)->toBe('brouillon')
        ->and($ecriture->journal_uuid)->not->toBeNull()
        ->and($ecriture->exercice_uuid)->not->toBeNull()
        ->and($ecriture->periode_uuid)->not->toBeNull()
        ->and($ecriture->date_valeur->toDateString())->toBe('2026-01-15')
        ->and($ecriture->date_validation)->toBeNull()
        ->and($ecriture->hash)->not->toBeNull()
        ->and($ecriture->piece)->toBe('SOURCE-1')
        ->and($ecriture->piece_uuid)->toBe('11111111-1111-4111-8111-111111111111')
        ->and($ecriture->source_uuid)->toBe('22222222-2222-4222-8222-222222222222')
        ->and($ecriture->lignes)->toHaveCount(3)
        ->and($ecriture->lignes->first()->journal_uuid)->toBe($ecriture->journal_uuid)
        ->and($ecriture->lignes->first()->uuid)->not->toBeNull()
        ->and(round((float) $ecriture->lignes->sum('debit'), 2))->toBe(round((float) $ecriture->lignes->sum('credit'), 2));

    expect(ExerciceComptable::query()->where('uuid', $ecriture->exercice_uuid)->exists())->toBeTrue()
        ->and(PeriodeComptable::query()->where('uuid', $ecriture->periode_uuid)->exists())->toBeTrue();
});

it('incrémente la séquence par journal et chaîne les hash', function (): void {
    $service = app(EcritureService::class);
    $premier = $service->enregistrerLot([ecritureTest()]);
    $second = $service->enregistrerLot([ecritureTest()]);
    $od = $service->enregistrerLot([ecritureTest(['journal_code' => 'OD', 'numero' => 'OD-1'])]);

    $ecriture1 = EcritureComptable::query()->findOrFail($premier[0]['id']);
    $ecriture2 = EcritureComptable::query()->findOrFail($second[0]['id']);
    $ecritureOd = EcritureComptable::query()->findOrFail($od[0]['id']);

    expect($ecriture1->numero)->toBe('VTE-2026-000001')
        ->and($ecriture2->numero)->toBe('VTE-2026-000002')
        ->and($ecritureOd->numero)->toBe('OD-2026-000001')
        ->and($ecriture2->hash_precedent)->toBe($ecriture1->hash)
        ->and($ecritureOd->hash_precedent)->not->toBe($ecriture2->hash);
});

it('refuse une écriture déséquilibrée sans rien enregistrer', function (): void {
    $ecriture = [
        'numero' => 'SOURCE-1',
        'date' => '2026-01-15',
        'libelle' => 'Vente de marchandises',
        'journal_code' => 'VTE',
        'piece_uuid' => '11111111-1111-4111-8111-111111111111',
        'source_uuid' => '22222222-2222-4222-8222-222222222222',
        'lignes' => [
            ['compte' => '411', 'libelle' => 'Client', 'debit' => 100, 'credit' => 0],
            ['compte' => '701', 'libelle' => 'Vente', 'debit' => 0, 'credit' => 90],
        ],
    ];
    expect(app(EcritureService::class)->enregistrerLot([$ecriture]))->toThrow(RuntimeException::class);

    expect(EcritureComptable::query()->count())->toBe(0);
});

it('utilise le compteur prochain_numero du journal comme séquence de référence', function (): void {
    $journal = JournalComptable::query()->where('code', 'VTE')->firstOrFail();
    $journal->update(['prochain_numero' => 7]);

    $resultat = app(EcritureService::class)->enregistrerLot([ecritureTest()]);

    expect($resultat[0]['numero'])->toBe('VTE-2026-000007')
        ->and($journal->fresh()->prochain_numero)->toBe(8);
});

it('rattache par défaut une écriture de facture au journal des ventes', function (): void {
    $donnees = ecritureTest();
    unset($donnees['journal_code']);

    $resultat = app(EcritureService::class)->enregistrerLot([$donnees], 99, null, 99);

    expect($resultat[0]['numero'])->toBe('VTE-2026-000001')
        ->and($resultat[0]['journal_code'])->toBe('VTE');
});
