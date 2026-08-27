<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Caissier;
use App\Models\Vendeur;
use App\Models\Commercial;
use App\Models\User;

echo "=== VÉRIFICATION DES COMPTES ORPHELINS ===\n\n";

// Vérifier les Users qui pointent vers des Caissiers qui n'existent plus
$usersCaissiers = User::where('authenticatable_type', 'App\Models\Caissier')->get();
echo "Users avec authenticatable_type = Caissier: " . $usersCaissiers->count() . "\n";
$orphansCaissiers = [];
foreach ($usersCaissiers as $user) {
    $caissier = Caissier::find($user->authenticatable_id);
    if (!$caissier) {
        $orphansCaissiers[] = $user;
        echo "  ORPHAN: User ID {$user->id} ({$user->name}) pointe vers Caissier ID {$user->authenticatable_id} qui n'existe plus\n";
    }
}

// Vérifier les Users qui pointent vers des Vendeurs qui n'existent plus
$usersVendeurs = User::where('authenticatable_type', 'App\Models\Vendeur')->get();
echo "\nUsers avec authenticatable_type = Vendeur: " . $usersVendeurs->count() . "\n";
$orphansVendeurs = [];
foreach ($usersVendeurs as $user) {
    $vendeur = Vendeur::find($user->authenticatable_id);
    if (!$vendeur) {
        $orphansVendeurs[] = $user;
        echo "  ORPHAN: User ID {$user->id} ({$user->name}) pointe vers Vendeur ID {$user->authenticatable_id} qui n'existe plus\n";
    }
}

// Vérifier les Users qui pointent vers des Commerciaux qui n'existent plus
$usersCommerciaux = User::where('authenticatable_type', 'App\Models\Commercial')->get();
echo "\nUsers avec authenticatable_type = Commercial: " . $usersCommerciaux->count() . "\n";
$orphansCommerciaux = [];
foreach ($usersCommerciaux as $user) {
    $commercial = Commercial::find($user->authenticatable_id);
    if (!$commercial) {
        $orphansCommerciaux[] = $user;
        echo "  ORPHAN: User ID {$user->id} ({$user->name}) pointe vers Commercial ID {$user->authenticatable_id} qui n'existe plus\n";
    }
}

echo "\n=== RÉSUMÉ ===\n";
echo "Total Users orphelins: " . (count($orphansCaissiers) + count($orphansVendeurs) + count($orphansCommerciaux)) . "\n";
echo "  - Caissiers orphelins: " . count($orphansCaissiers) . "\n";
echo "  - Vendeurs orphelins: " . count($orphansVendeurs) . "\n";
echo "  - Commerciaux orphelins: " . count($orphansCommerciaux) . "\n";

echo "\n=== VÉRIFICATION DES ENTITÉS SANS COMPTE USER ===\n";
$caissiersSansUser = Caissier::doesntHave('user')->get();
echo "Caissiers sans compte User: " . $caissiersSansUser->count() . "\n";
foreach ($caissiersSansUser as $c) {
    echo "  - {$c->nom_complet} (ID: {$c->id}, Email: " . ($c->email ?: 'N/A') . ")\n";
}

$vendeursSansUser = Vendeur::doesntHave('user')->get();
echo "\nVendeurs sans compte User: " . $vendeursSansUser->count() . "\n";
foreach ($vendeursSansUser as $v) {
    echo "  - {$v->nom_complet} (ID: {$v->id}, Email: " . ($v->email ?: 'N/A') . ")\n";
}

$commerciauxSansUser = Commercial::doesntHave('user')->get();
echo "\nCommerciaux sans compte User: " . $commerciauxSansUser->count() . "\n";
foreach ($commerciauxSansUser as $c) {
    echo "  - {$c->nom_complet} (ID: {$c->id}, Email: " . ($c->email ?: 'N/A') . ")\n";
}

