<?php

it('affiche le nom du client et les indicateurs de configuration dans le modal de livraison', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('transporteurSelectionne')
        ->toContain('clientConfiguration')
        ->toContain('referenceBordereauConfiguration')
        ->toContain('quantiteTotaleConfiguration')
        ->toContain('Adresse de livraison')
        ->toContain('Articles à livrer')
        ->toContain('Affecter la livraison')
        ->toContain('Créer la tournée')
        ->not->toContain("{{ livraisonAConfigurer?.client || 'Client' }}");
});

it('construit une tournée à partir de livraisons existantes dans le modal multi-points', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('Parcours de la tournée')
        ->toContain('Chaque point correspond à une livraison existante')
        ->toContain('ouvrirAjoutPointTournee')
        ->toContain('ouvrirModalPointTournee')
        ->toContain('modalPointTournee')
        ->toContain('pointTourneeSelectionne')
        ->toContain('nombreArticlesTournee')
        ->toContain('quantiteTotaleTournee')
        ->toContain('rechercherLivraisonsPointTournee')
        ->toContain("statut: 'en_preparation'")
        ->toContain('sans_tournee: 1')
        ->toContain('selectionnerLivraisonPointTournee')
        ->toContain('retirerPointTournee')
        ->toContain("post('/tournees/depuis-livraisons'")
        ->toContain('livraison_ids')
        ->toContain('normaliserPointTournee')
        ->toContain('point.adresse_livraison')
        ->toContain('point.contact_livraison')
        ->not->toContain('📋 {{ point.bordereau_reference }}')
        ->not->toContain('creerPointVide');
});

it('confirme la création d’une tournée et précise le lieu et le contact de chaque point', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('modalConfirmationTournee')
        ->toContain('confirmationTournee')
        ->toContain('confirmerCreationTournee')
        ->toContain('fermerConfirmationTournee')
        ->toContain('Confirmer la création de la tournée')
        ->toContain('confirmationTournee.points')
        ->toContain('adressePointTournee')
        ->toContain('contactPointTournee')
        ->toContain('pointTourneeEnCours')
        ->toContain('Lieu de livraison')
        ->toContain('Contact de livraison')
        ->toContain('confirmerPointTournee')
        ->toContain('enregistrerCoordonneesPointTournee')
        ->toContain('adresse_livraison')
        ->toContain('contact_livraison')
        ->toContain("post('/tournees/depuis-livraisons'");
});

it('distingue les livraisons individuelles des tournées dans le suivi', function () {
    $projectRoot = dirname(__DIR__, 2);
    $source = file_get_contents($projectRoot.'/resources/js/components/viewsExSafe/GestionLivraisons.vue');

    expect($source)
        ->toContain('Individuelle (directe)')
        ->toContain('🚚 Individuelle')
        ->toContain('Livraison rattachée à une tournée')
        ->toContain('Voir les livraisons de la tournée')
        ->toContain('ouvrirDetailTourneeDepuisLivraison')
        ->toContain('livraisonDetaillee.tournee_id');
});

it('compile le template du composant de gestion des livraisons', function () {
    $process = new Symfony\Component\Process\Process(['node', '--input-type=module', '-e', <<<'JS'
import fs from 'node:fs';
import assert from 'node:assert/strict';
import { parse, compileTemplate } from '@vue/compiler-sfc';

const filename = 'resources/js/components/viewsExSafe/GestionLivraisons.vue';
const source = fs.readFileSync(filename, 'utf8');
const { descriptor, errors } = parse(source, { filename });
assert.deepEqual(errors, [], filename);

const template = compileTemplate({ source: descriptor.template.content, filename, id: filename });
assert.deepEqual(template.errors, [], filename);
JS], dirname(__DIR__, 2));
    $process->setTimeout(120)->mustRun();

    expect($process->isSuccessful())->toBeTrue();
});
