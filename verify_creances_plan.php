<?php
/**
 * Plan : Vérifications et corrections créances / paiements
 * Exécution : php verify_creances_plan.php (depuis la racine du projet)
 */
$base = __DIR__;
require $base . '/vendor/autoload.php';
$app = require_once $base . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
$db = app('db');

echo "=== Étape 1 : Vérifications en base ===\n\n";

// 1.1 Paiements avec les deux clés
echo "1.1 Paiements incohérents (facture_id ET facture_vente_direct_id non null) :\n";
$both = $db->table('paiements')
    ->whereNotNull('facture_id')
    ->whereNotNull('facture_vente_direct_id')
    ->get(['id', 'facture_id', 'facture_vente_direct_id', 'montant', 'date_paiement']);
echo count($both) . " ligne(s)\n";
foreach ($both as $p) {
    echo "  id={$p->id} facture_id={$p->facture_id} facture_vente_direct_id={$p->facture_vente_direct_id} montant={$p->montant}\n";
}

// 1.2 Paiements mal attribués (facture_id = id FVD, facture_vente_direct_id null)
echo "\n1.2 Paiements mal attribués (facture_id = id FVD, facture_vente_direct_id null) :\n";
$fvdIds = $db->table('facture_vente_directs')->pluck('id')->toArray();
$wrong = $db->table('paiements')
    ->whereNotNull('facture_id')
    ->whereIn('facture_id', $fvdIds)
    ->whereNull('facture_vente_direct_id')
    ->get(['id', 'facture_id', 'facture_vente_direct_id', 'montant']);
echo count($wrong) . " ligne(s)\n";
foreach ($wrong as $p) {
    echo "  id={$p->id} facture_id={$p->facture_id} montant={$p->montant}\n";
}

// 1.3 Suivi_creances soldées avec montant_restant > 0
echo "\n1.3 Suivi_creances statut=solde mais montant_restant > 0 :\n";
$badSuivi = $db->table('suivi_creances')
    ->where('statut_suivi', 'solde')
    ->where('montant_restant', '>', 0)
    ->get(['id', 'facture_id', 'statut_suivi', 'montant_restant']);
echo count($badSuivi) . " ligne(s)\n";
foreach ($badSuivi as $s) {
    echo "  id={$s->id} facture_id={$s->facture_id} montant_restant={$s->montant_restant}\n";
}

// 1.4 Doublon FA0210260116073002
echo "\n1.4 Facture FA0210260116073002 (factures + facture_vente_directs) :\n";
$f = $db->table('factures')->where('code_facture', 'FA0210260116073002')->first();
$fvd = $db->table('facture_vente_directs')->where('code_facture', 'FA0210260116073002')->first();
echo "  factures: " . ($f ? "id={$f->id} client_id={$f->client_id}" : "aucune") . "\n";
echo "  facture_vente_directs: " . ($fvd ? "id={$fvd->id} client_id={$fvd->client_id}" : "aucune") . "\n";

// 1.5 Paiement 20 et FVD BZFA10256
echo "\n1.5 Paiement 20 et FVD BZFA10256 :\n";
$p20 = $db->table('paiements')->where('id', 20)->first();
$bzf = $db->table('facture_vente_directs')->where('code_facture', 'BZFA10256')->first();
echo "  paiement 20: " . ($p20 ? "facture_id=" . ($p20->facture_id ?? 'null') . " facture_vente_direct_id=" . ($p20->facture_vente_direct_id ?? 'null') : "aucun") . "\n";
echo "  FVD BZFA10256: " . ($bzf ? "id={$bzf->id}" : "aucune") . "\n";

// Étape 2 : migration déjà exécutée ?
$migrationRun = $db->table('migrations')->where('migration', 'like', '%fix_paiements_facture_vente_direct_attribution%')->exists();
echo "\n=== Étape 2 : Migration fix_paiements_facture_vente_direct_attribution ===\n";
echo "  Déjà exécutée : " . ($migrationRun ? "oui" : "non") . "\n";

if (count($wrong) > 0 && !$migrationRun) {
    echo "  Exécution de la migration...\n";
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--path' => 'database/migrations/2026_02_25_120000_fix_paiements_facture_vente_direct_attribution.php']);
    echo "  " . trim(\Illuminate\Support\Facades\Artisan::output());
} elseif (count($wrong) > 0 && $migrationRun) {
    echo "  Migration déjà exécutée mais des lignes mal attribuées restent (à vérifier manuellement).\n";
}

// Étape 3 : corrections optionnelles
echo "\n=== Étape 3 : Corrections données ===\n";
if (count($both) > 0) {
    echo "  Correction 1.1 : paiements avec les deux clés...\n";
    $fvdIdsSet = array_flip($fvdIds);
    foreach ($both as $p) {
        if (isset($fvdIdsSet[$p->facture_id])) {
            $db->table('paiements')->where('id', $p->id)->update(['facture_vente_direct_id' => $p->facture_id, 'facture_id' => null]);
        } else {
            $db->table('paiements')->where('id', $p->id)->update(['facture_vente_direct_id' => null]);
        }
    }
    echo "  " . count($both) . " ligne(s) corrigée(s).\n";
}
if (count($badSuivi) > 0) {
    echo "  Correction 1.3 : suivi_creances solde avec montant_restant > 0 -> montant_restant = 0...\n";
    $db->table('suivi_creances')
        ->where('statut_suivi', 'solde')
        ->where('montant_restant', '>', 0)
        ->update(['montant_restant' => 0]);
    echo "  " . count($badSuivi) . " ligne(s) corrigée(s).\n";
}
if (count($both) === 0 && count($badSuivi) === 0) {
    echo "  Aucune correction nécessaire.\n";
}

echo "\n=== Terminé. Contrôle manuel (étape 4) : liste créances, détail BZFA10256, reçu PDF paiement 20. ===\n";
