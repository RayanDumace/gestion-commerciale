<?php

namespace App\Http\Controllers;

/**
 * Script Controller pour créer des proformas validées en factures
 * avec différents niveaux de recouvrement
 *
 * Logique de recouvrement :
 * - Délai client normal
 * - Délai client + 30 jours (Relance 1)
 * - Délai client + 60 jours (Relance 2)
 * - Délai client + 90 jours (Contentieux)
 */

use App\Models\Agence;
use App\Models\AlerteCreance;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\FactureVenteDirect;
use App\Models\ModePaiement;
use App\Models\SuiviCreance;
use App\Models\Vendeur;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreerProformasRecouvrementController extends Controller
{
    /**
     * Niveaux de recouvrement avec leurs paramètres
     */
    private const NIVEAUX_RECOUVREMENT = [
        'normal' => [
            'label' => 'Dans les délais',
            'jours_max' => 0,
            'couleur' => 'green',
            'niveau' => 0,
            'description' => 'Échéance non dépassée',
        ],
        'retard_simple' => [
            'label' => 'Retard simple',
            'jours_min' => 1,
            'jours_max' => 29,
            'couleur' => 'yellow',
            'niveau' => 1,
            'description' => 'Retard sans action requise',
        ],
        'relance_1' => [
            'label' => 'Relance 1',
            'jours_min' => 30,
            'jours_max' => 59,
            'couleur' => 'orange',
            'niveau' => 2,
            'description' => 'Première relance automatique',
        ],
        'relance_2' => [
            'label' => 'Relance 2',
            'jours_min' => 60,
            'jours_max' => 89,
            'couleur' => 'red',
            'niveau' => 3,
            'description' => 'Deuxième relance avec mise en demeure',
        ],
        'contentieux' => [
            'label' => 'Contentieux',
            'jours_min' => 90,
            'jours_max' => 999,
            'couleur' => 'purple',
            'niveau' => 4,
            'description' => 'Procédure contentieuse engagée',
        ],
    ];

    /**
     * Créer les proformas de test en recouvrement
     */
    public function creerProformasRecouvrement(Request $request)
    {
        try {
            DB::beginTransaction();

            $dateDebut = Carbon::now();
            echo "🚀 DÉBUT DE LA CRÉATION DES PROFORMAS DE RECOUVREMENT\n";
            echo "==================================================\n";
            echo '⏰ Date et heure de début : '.$dateDebut->format('d/m/Y à H:i:s')."\n";
            echo '📅 Jour de la semaine : '.$dateDebut->format('l')."\n";
            echo '🌍 Fuseau horaire : '.$dateDebut->format('T')."\n";
            echo str_repeat('=', 50)."\n\n";

            // 1. Vérifier et créer les données de base nécessaires
            $this->verifierDonneesBase();

            // 2. Créer 10 proformas avec différents niveaux de recouvrement
            $factures = $this->creerFacturesTest();

            // 3. Créer les suivis de créances correspondants
            $suiviCreances = $this->creerSuiviCreances($factures);

            // 4. Générer les alertes et relances selon les niveaux
            $this->genererAlertesRelances($suiviCreances);

            // 5. Afficher le résumé
            $this->afficherResume($suiviCreances);

            DB::commit();

            $dateFin = Carbon::now();
            $duree = $dateDebut->diffInSeconds($dateFin);

            echo "\n".str_repeat('=', 50)."\n";
            echo "🏁 FIN DE LA CRÉATION\n";
            echo str_repeat('=', 50)."\n";
            echo '⏰ Date et heure de fin : '.$dateFin->format('d/m/Y à H:i:s')."\n";
            echo "⏱️ Durée totale d'exécution : ".$duree." secondes\n";
            echo "✅ Création terminée avec succès !\n";
            echo "🔗 Accédez à l'onglet 'Recouvrement' pour voir les résultats.\n";

            return response()->json([
                'success' => true,
                'message' => 'Proformas de recouvrement créées avec succès',
                'factures_creees' => count($factures),
                'suivis_creances' => count($suiviCreances),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            echo '❌ Erreur : '.$e->getMessage()."\n";

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Vérifier et créer les données de base nécessaires
     */
    private function verifierDonneesBase()
    {
        echo "📋 Vérification des données de base...\n";

        // Vérifier qu'il y a des clients
        if (Client::count() < 5) {
            $this->creerClientsTest();
        }

        // Vérifier qu'il y a des commerciaux/vendeurs
        if (Commercial::count() < 2) {
            $this->creerCommerciauxTest();
        }

        if (Vendeur::count() < 2) {
            $this->creerVendeursTest();
        }

        // Vérifier les modes de paiement
        if (ModePaiement::count() == 0) {
            $this->creerModesPaiementTest();
        }

        echo "✅ Données de base vérifiées.\n\n";
    }

    /**
     * Créer des clients de test avec différents délais d'échéance
     */
    private function creerClientsTest()
    {
        echo "👥 Création de clients de test...\n";

        $clients = [
            ['nom' => 'SARL TECH PLUS', 'delai_echeance' => 30, 'type' => 'entreprise'],
            ['nom' => 'Boutique Marie', 'delai_echeance' => 15, 'type' => 'particulier'],
            ['nom' => 'ECOM TRADING', 'delai_echeance' => 45, 'type' => 'entreprise'],
            ['nom' => 'Restaurant Le Palais', 'delai_echeance' => 30, 'type' => 'entreprise'],
            ['nom' => 'Pharmacie Centrale', 'delai_echeance' => 60, 'type' => 'entreprise'],
            ['nom' => 'Ministère Santé', 'delai_echeance' => 90, 'type' => 'gouvernement'],
            ['nom' => 'Supérette Bonheur', 'delai_echeance' => 20, 'type' => 'particulier'],
        ];

        foreach ($clients as $clientData) {
            Client::create([
                'code' => 'CLI'.str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                'nom' => $clientData['nom'],
                'type' => $clientData['type'],
                'delai_echeance' => $clientData['delai_echeance'],
                'telephone' => '6'.rand(70000000, 99999999),
                'adresse' => 'Douala, Cameroun',
                'plafond_credit' => rand(500000, 5000000),
            ]);
        }

        echo '✅ '.count($clients)." clients créés.\n";
    }

    /**
     * Créer des commerciaux de test
     */
    private function creerCommerciauxTest()
    {
        echo "🤝 Création de commerciaux de test...\n";

        $commerciaux = [
            ['nom' => 'KOUAM', 'prenom' => 'Jean-Baptiste', 'telephone' => '677123456'],
            ['nom' => 'MBALLA', 'prenom' => 'Marie-Claire', 'telephone' => '698765432'],
            ['nom' => 'NGUEMA', 'prenom' => 'Patrick', 'telephone' => '655987654'],
        ];

        foreach ($commerciaux as $commercial) {
            Commercial::create([
                'code' => 'COM'.str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT),
                'nom' => $commercial['nom'],
                'prenom' => $commercial['prenom'],
                'telephone' => $commercial['telephone'],
                'email' => strtolower($commercial['prenom'].'.'.$commercial['nom'].'@exsafe.com'),
                'poste' => 'Commercial Senior',
                'statut' => 'actif',
            ]);
        }

        echo '✅ '.count($commerciaux)." commerciaux créés.\n";
    }

    /**
     * Créer des vendeurs de test
     */
    private function creerVendeursTest()
    {
        echo "🏪 Création de vendeurs de test...\n";

        // Créer une agence si nécessaire
        $agence = Agence::firstOrCreate([
            'nom' => 'Agence Douala Centre',
        ], [
            'code' => 'DLA001',
            'adresse' => 'Akwa, Douala',
            'telephone' => '233445566',
        ]);

        $vendeurs = [
            ['nom' => 'TCHOUMI', 'prenom' => 'Serge', 'telephone' => '679111222'],
            ['nom' => 'BIYA', 'prenom' => 'Florence', 'telephone' => '698333444'],
            ['nom' => 'MESSI', 'prenom' => 'Lionel', 'telephone' => '677555666'],
        ];

        foreach ($vendeurs as $vendeur) {
            Vendeur::create([
                'code' => 'VEN'.str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT),
                'nom' => $vendeur['nom'],
                'prenom' => $vendeur['prenom'],
                'telephone' => $vendeur['telephone'],
                'email' => strtolower($vendeur['prenom'].'.'.$vendeur['nom'].'@exsafe.com'),
                'agence_id' => $agence->id, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id),
                'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->id),
                'statut' => 'actif',
            ]);
        }

        echo '✅ '.count($vendeurs)." vendeurs créés.\n";
    }

    /**
     * Créer des modes de paiement de test
     */
    private function creerModesPaiementTest()
    {
        echo "💳 Création de modes de paiement...\n";

        $modes = [
            ['libelle' => 'Espèces', 'code' => 'ESP'],
            ['libelle' => 'Chèque', 'code' => 'CHQ'],
            ['libelle' => 'Virement bancaire', 'code' => 'VIR'],
            ['libelle' => 'Mobile Money', 'code' => 'MOB'],
        ];

        foreach ($modes as $mode) {
            ModePaiement::create($mode);
        }

        echo '✅ '.count($modes)." modes de paiement créés.\n";
    }

    /**
     * Créer 10 factures de test avec différents niveaux de recouvrement
     */
    private function creerFacturesTest()
    {
        echo "📄 Création de 10 factures de test...\n";

        $clients = Client::all();
        $commerciaux = Commercial::all();
        $vendeurs = Vendeur::all();
        $factures = [];

        // Répartition des niveaux de recouvrement - FORCER 10 FACTURES
        $repartitionNiveaux = [
            'normal' => 1,           // 1 facture dans les délais
            'retard_simple' => 2,    // 2 factures en retard simple
            'relance_1' => 3,        // 3 factures nécessitant relance 1
            'relance_2' => 2,        // 2 factures nécessitant relance 2
            'contentieux' => 2,       // 2 factures en contentieux
        ];

        $index = 1;
        foreach ($repartitionNiveaux as $niveau => $nombre) {
            for ($i = 0; $i < $nombre; $i++) {
                $client = $clients->random();
                $facture = $this->creerFactureAvecNiveau($client, $niveau, $index, $commerciaux, $vendeurs);
                $factures[] = $facture;
                $index++;
            }
        }

        echo '✅ '.count($factures)." factures créées avec différents niveaux de recouvrement.\n\n";

        return $factures;
    }

    /**
     * Créer une facture avec un niveau de recouvrement spécifique
     */
    private function creerFactureAvecNiveau($client, $niveau, $index, $commerciaux, $vendeurs)
    {
        $niveauConfig = self::NIVEAUX_RECOUVREMENT[$niveau];
        $dateActuelle = Carbon::now();

        // Calculer les dates selon le niveau - LOGIQUE CORRIGÉE
        if ($niveau === 'normal') {
            $joursRetard = 0; // Pas de retard
            $dateEcheance = $dateActuelle->copy()->addDays(30); // Échéance dans 30 jours
        } elseif ($niveau === 'retard_simple') {
            $joursRetard = rand(1, 29); // 1-29 jours de retard
            $dateEcheance = $dateActuelle->copy()->subDays($joursRetard);
        } elseif ($niveau === 'relance_1') {
            $joursRetard = rand(30, 59); // 30-59 jours de retard
            $dateEcheance = $dateActuelle->copy()->subDays($joursRetard);
        } elseif ($niveau === 'relance_2') {
            $joursRetard = rand(60, 89); // 60-89 jours de retard
            $dateEcheance = $dateActuelle->copy()->subDays($joursRetard);
        } else { // contentieux
            $joursRetard = rand(90, 150); // 90-150 jours de retard
            $dateEcheance = $dateActuelle->copy()->subDays($joursRetard);
        }

        $dateFacture = $dateEcheance->copy()->subDays(30); // Facture 30 jours avant échéance
        $montant = rand(500000, 5000000); // Entre 500k et 5M FCFA

        // AFFICHER TOUTES LES DATES POUR DÉBOGUER
        echo "📋 Facture {$index}: {$client->nom}\n";
        echo "   📅 Niveau: {$niveauConfig['label']} (Niveau {$niveauConfig['niveau']}/4)\n";
        echo '   ⏰ Date actuelle: '.$dateActuelle->format('d/m/Y')."\n";
        echo '   📄 Date facture: '.$dateFacture->format('d/m/Y')."\n";
        echo '   🎯 Date échéance: '.$dateEcheance->format('d/m/Y')."\n";
        echo "   📊 Jours de retard: {$joursRetard}\n";
        echo '   💰 Montant: '.number_format($montant, 0, ',', ' ')." FCFA\n\n";

        $vendeur = $vendeurs->isNotEmpty() ? $vendeurs->random() : null;
        $commercial = $commerciaux->isNotEmpty() ? $commerciaux->random() : null;

        $facture = FactureVenteDirect::create([
            'code_facture' => 'FACVTD'.$dateFacture->format('YmdHis').str_pad($index, 3, '0', STR_PAD_LEFT),
            'type_facture' => 'proforma_validee',
            'type_document' => 'proforma', // document créance (éligible aux encaissements créance)
            'client_id' => $client->id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $client->id),
            'commercial_id' => $commercial ? $commercial->id : null, 'commercial_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('commerciaux', $commercial ? $commercial->id : null),
            'vendeur_id' => $vendeur ? $vendeur->id : null, 'vendeur_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('vendeurs', $vendeur ? $vendeur->id : null),
            'acheteur' => $client->nom, // Champ requis
            'vendeur' => $vendeur ? $vendeur->nom.' '.$vendeur->prenom : 'Non assigné', // Champ requis
            'mode_paiement' => 'ESP', // Champ requis - Espèces par défaut
            'date_facture' => $dateFacture,
            'date_echeance' => $dateEcheance,
            'montant_ht' => $montant,
            'montant_ttc' => $montant * 1.1925, // Avec TVA 19.25%
            'total_ttc' => $montant * 1.1925,
            'acompte' => 0,
            'statut' => 'validée',
            'commentaire' => "Facture de test - Niveau: {$niveauConfig['label']}",
        ]);

        return $facture;
    }

    /**
     * Créer les suivis de créances pour les factures
     */
    private function creerSuiviCreances($factures)
    {
        echo "📊 Création des suivis de créances...\n";

        $suiviCreances = [];

        foreach ($factures as $facture) {
            // Calculer le niveau de recouvrement actuel
            $joursRetard = $this->calculerJoursRetard($facture);
            $niveau = $this->determinerNiveau($joursRetard);
            $niveauConfig = self::NIVEAUX_RECOUVREMENT[$niveau];

            $suiviCreance = SuiviCreance::create([
                'facture_id' => $facture->id, 'facture_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('factures', $facture->id),
                'client_id' => $facture->client_id, 'client_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('clients', $facture->client_id),
                'montant_initial' => $facture->total_ttc,
                'acompte_initial' => $facture->acompte,
                'montant_restant' => $facture->total_ttc - $facture->acompte,
                'pourcentage_paye' => $facture->acompte > 0 ? ($facture->acompte / $facture->total_ttc) * 100 : 0,
                'statut_suivi' => $niveau === 'contentieux' ? 'recouvrement' : 'en_retard',
                'nombre_relances' => $this->calculerNombreRelances($niveau),
                'nombre_rappel' => rand(0, 2),
                'date_derniere_relance' => $niveau !== 'retard_simple' ? Carbon::now()->subDays(rand(1, 15)) : null,
                'commentaires_suivi' => "Niveau {$niveauConfig['niveau']}: {$niveauConfig['description']}",
            ]);

            $suiviCreances[] = $suiviCreance;

            echo "  ✓ Suivi créé pour {$facture->code_facture} - Niveau: {$niveauConfig['label']}\n";
        }

        echo '✅ '.count($suiviCreances)." suivis de créances créés.\n\n";

        return $suiviCreances;
    }

    /**
     * Générer les alertes et relances selon les niveaux
     */
    private function genererAlertesRelances($suiviCreances)
    {
        echo "🚨 Génération des alertes et relances...\n";

        foreach ($suiviCreances as $suiviCreance) {
            $facture = $suiviCreance->facture;
            $joursRetard = $this->calculerJoursRetard($facture);
            $niveau = $this->determinerNiveau($joursRetard);

            // Générer les alertes selon le niveau
            $this->genererAlertesNiveau($suiviCreance, $niveau, $joursRetard);
        }

        echo "✅ Alertes et relances générées.\n\n";
    }

    /**
     * Générer les alertes spécifiques à un niveau
     */
    private function genererAlertesNiveau($suiviCreance, $niveau, $joursRetard)
    {
        $facture = $suiviCreance->facture;
        $alertesTypes = [];

        switch ($niveau) {
            case 'relance_1':
                $alertesTypes = ['rappel', 'relance'];
                break;
            case 'relance_2':
                $alertesTypes = ['rappel', 'relance', 'mise_en_demeure'];
                break;
            case 'contentieux':
                $alertesTypes = ['rappel', 'relance', 'mise_en_demeure', 'recouvrement'];
                break;
        }

        foreach ($alertesTypes as $index => $typeAlerte) {
            $dateAlerte = Carbon::now()->subDays(rand(5, 30));

            AlerteCreance::create([
                'creance_id' => $facture->id, 'creance_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $facture->id),
                'type_alerte' => $typeAlerte,
                'date_alerte' => $dateAlerte,
                'date_echeance' => $facture->date_echeance,
                'montant_du' => $suiviCreance->montant_restant,
                'jours_retard' => $joursRetard,
                'statut_alerte' => 'envoyee',
                'mode_envoi' => ['email', 'courrier', 'telephone'][rand(0, 2)],
                'contenu_message' => $this->genererMessageAlerte($typeAlerte, $facture, $joursRetard),
            ]);
        }
    }

    /**
     * Générer un message d'alerte selon le type
     */
    private function genererMessageAlerte($type, $facture, $joursRetard)
    {
        $messages = [
            'rappel' => "Rappel amiable pour la facture {$facture->code_facture} échue depuis {$joursRetard} jours.",
            'relance' => "Première relance pour la facture {$facture->code_facture}. Retard de {$joursRetard} jours.",
            'mise_en_demeure' => "Mise en demeure pour la facture {$facture->code_facture}. Retard de {$joursRetard} jours.",
            'recouvrement' => "Procédure de recouvrement engagée pour la facture {$facture->code_facture}. Retard de {$joursRetard} jours.",
        ];

        return $messages[$type] ?? "Alerte pour la facture {$facture->code_facture}";
    }

    /**
     * Calculer le nombre de jours de retard
     */
    private function calculerJoursRetard($facture)
    {
        $dateEcheance = Carbon::parse($facture->date_echeance);
        $maintenant = Carbon::now();

        return max(0, $dateEcheance->diffInDays($maintenant, false));
    }

    /**
     * Déterminer le niveau de recouvrement selon les jours de retard
     */
    private function determinerNiveau($joursRetard)
    {
        foreach (self::NIVEAUX_RECOUVREMENT as $niveau => $config) {
            if (isset($config['jours_min']) && isset($config['jours_max'])) {
                if ($joursRetard >= $config['jours_min'] && $joursRetard <= $config['jours_max']) {
                    return $niveau;
                }
            } elseif (isset($config['jours_max']) && $joursRetard <= $config['jours_max']) {
                return $niveau;
            }
        }

        return 'contentieux'; // Par défaut si très en retard
    }

    /**
     * Calculer le nombre de relances selon le niveau
     */
    private function calculerNombreRelances($niveau)
    {
        $relances = [
            'retard_simple' => 0,
            'relance_1' => 1,
            'relance_2' => 2,
            'contentieux' => rand(3, 6),
        ];

        return $relances[$niveau] ?? 0;
    }

    /**
     * Afficher un résumé des créations
     */
    private function afficherResume($suiviCreances)
    {
        echo "📈 RÉSUMÉ DES CRÉANCES CRÉÉES\n";
        echo str_repeat('=', 50)."\n";

        $resume = [];
        $montantTotal = 0;

        foreach ($suiviCreances as $suiviCreance) {
            $facture = $suiviCreance->facture;
            $joursRetard = $this->calculerJoursRetard($facture);
            $niveau = $this->determinerNiveau($joursRetard);
            $niveauConfig = self::NIVEAUX_RECOUVREMENT[$niveau];

            if (! isset($resume[$niveau])) {
                $resume[$niveau] = [
                    'config' => $niveauConfig,
                    'count' => 0,
                    'montant' => 0,
                ];
            }

            $resume[$niveau]['count']++;
            $resume[$niveau]['montant'] += $suiviCreance->montant_restant;
            $montantTotal += $suiviCreance->montant_restant;
        }

        foreach ($resume as $niveau => $data) {
            $config = $data['config'];
            echo sprintf(
                "🔸 %s (Niveau %d): %d factures - %s FCFA\n",
                $config['label'],
                $config['niveau'],
                $data['count'],
                number_format($data['montant'], 0, ',', ' ')
            );
        }

        echo str_repeat('-', 50)."\n";
        echo sprintf(
            "💰 TOTAL: %d factures - %s FCFA\n",
            count($suiviCreances),
            number_format($montantTotal, 0, ',', ' ')
        );
        echo str_repeat('=', 50)."\n";
    }

    /**
     * Méthode utilitaire pour obtenir les niveaux de recouvrement
     */
    public static function getNiveauxRecouvrement()
    {
        return self::NIVEAUX_RECOUVREMENT;
    }

    /**
     * Méthode pour calculer le niveau d'une créance existante
     */
    public static function calculerNiveauCreance($joursRetard)
    {
        foreach (self::NIVEAUX_RECOUVREMENT as $niveau => $config) {
            if (isset($config['jours_min']) && isset($config['jours_max'])) {
                if ($joursRetard >= $config['jours_min'] && $joursRetard <= $config['jours_max']) {
                    return $niveau;
                }
            } elseif (isset($config['jours_max']) && $joursRetard <= $config['jours_max']) {
                return $niveau;
            }
        }

        return 'contentieux';
    }
}
