<?php

function gestionCaissiersSource(string $chemin): string
{
    $source = file_get_contents(dirname(__DIR__, 2).'/'.$chemin);

    expect($source)->not->toBeFalse();

    return $source;
}

it('rebuilds the caissier screen as a fast single-screen workspace', function (): void {
    $vue = gestionCaissiersSource('resources/js/components/viewsExSafe/GestionCaissiers.vue');

    expect($vue)
        ->toStartWith('<template>')
        ->toContain('<script setup lang="ts">')
        ->toContain('Gestion des caissiers')
        ->toContain('Mettre à jour les informations du caissier')
        ->toContain('PaginationSimple')
        ->toContain('per_page: 10')
        ->toContain('AbortController')
        ->toContain('chargerCaissiers(1)')
        ->toContain('chargerAgences()')
        ->toContain('params: { all: 1 }')
        ->toContain('setTimeout(() => {')
        ->toContain('FormSection')
        ->toContain('PasswordResetModal')
        ->toContain('initiales(caissier)')
        ->toContain('animate-pulse')
        ->toContain('function classeChamp(champ: string): string')
        ->toContain('function erreurChamp(champ: string): string')
        ->not->toContain('console.log(')
        ->not->toContain('alert(')
        ->not->toContain('CheckCheck');
});

it('splits caisse identifiers by uuid instead of by string type', function (): void {
    $vue = gestionCaissiersSource('resources/js/components/viewsExSafe/GestionCaissiers.vue');

    expect($vue)
        ->toContain('function estUuid(valeur: unknown): valeur is string')
        ->toContain('const UUID_REGEX =')
        ->toContain('ids.push(caisseId)')
        ->not->toContain('new Set(formCaissier.caisse_ids.map')
        ->toContain('caisse_uuids: caisseIds.filter(estUuid)')
        ->toContain('const caisseUuids = caisseIdentifiants.filter(estUuid);')
        ->toContain('caisse_ids: caisseIds,')
        ->toContain('caisse_principale_id: !principaleEstUuid && principaleId !== null ? Number(principaleId) : null')
        ->toContain('caisse_principale_uuid: principaleEstUuid ? principaleId : null');
});

it('groups caissier actions in a dropdown and shows the assigned caisses', function (): void {
    $vue = gestionCaissiersSource('resources/js/components/viewsExSafe/GestionCaissiers.vue');

    expect($vue)
        ->toContain('<th class="px-4 py-3">Caisses rattachées</th>')
        ->not->toContain('<th class="px-4 py-3">Statut</th>')
        ->not->toContain('<th class="px-4 py-3 text-right">Limite journalière</th>')
        ->toContain('v-for="colonne in 6"')
        ->toContain('colspan="6"')
        ->toContain('classeLigneStatut(caissier.statut)')
        ->toContain("suspendu: 'bg-amber-50/80 hover:bg-amber-50'")
        ->toContain('caissier.caisses?.length')
        ->toContain('caisse.is_principale')
        ->toContain('<DropdownMenuTrigger as-child>')
        ->toContain('variant="destructive"')
        ->not->toContain('title="Réinitialiser le mot de passe"');
});

it('serves the redesigned list with shared formatting and server statistics', function (): void {
    $controleur = gestionCaissiersSource('app/Http/Controllers/CaissierController.php');

    expect($controleur)
        ->toContain('if ($request->filled(\'page\') || $request->filled(\'per_page\'))')
        ->toContain('min(max($request->integer(\'per_page\', 10), 1), 50)')
        ->toContain('$statistiquesQuery = (clone $query);')
        ->toContain('private function formaterCaissier(Caissier $caissier): array')
        ->toContain('private function calculerStatistiques(Builder $query): array')
        ->toContain('private function requeteStatistiques(): Builder')
        ->toContain('\'statistiques\' => $this->calculerStatistiques($statistiquesQuery)')
        ->toContain('\'date_affectation_formatee\' => $caissier->date_affectation?->format(\'d/m/Y\')');
});
