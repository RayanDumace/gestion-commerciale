<?php

use App\Models\ModePaiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('prevents deleting system payment modes', function (): void {
    $user = User::factory()->create();
    $mode = ModePaiement::query()->whereRaw('UPPER(libelle) = ?', ['ESPECE'])->firstOrFail();

    expect($mode->systeme)->toBeTrue();

    $this->actingAs($user)
        ->deleteJson("/mode-paiements/{$mode->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Ce mode de paiement est un mode système et ne peut pas être supprimé.');

    $this->assertDatabaseHas('mode_paiements', ['id' => $mode->id]);
});

it('allows deleting non-system payment modes when unused', function (): void {
    $user = User::factory()->create();
    $mode = ModePaiement::query()->create([
        'libelle' => 'ORANGE MONEY',
        'delai_echeance' => 0,
        'actif' => true,
        'systeme' => false,
    ]);

    $this->actingAs($user)
        ->deleteJson("/mode-paiements/{$mode->id}")
        ->assertOk();

    $this->assertDatabaseMissing('mode_paiements', ['id' => $mode->id]);
});
