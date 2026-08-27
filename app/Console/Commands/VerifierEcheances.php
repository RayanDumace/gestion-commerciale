<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FactureVenteDirect;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class VerifierEcheances extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'creances:verifier-echeances {--alertes : Générer des alertes} {--relances : Générer des relances}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Vérifier les échéances et générer des alertes/relances';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('=== VÉRIFICATION DES ÉCHÉANCES ===');

        // Récupérer les créances actives
        $creancesActives = FactureVenteDirect::where('statut', 'validée')
            ->whereNotNull('date_echeance')
            ->with(['client', 'paiements'])
            ->get()
            ->filter(function ($facture) {
                $totalPaye = $facture->acompte + $facture->paiements()->sum('montant');
                return $facture->total_ttc > $totalPaye;
            });

        $this->info("Créances actives trouvées: " . $creancesActives->count());

        $alertes = [];
        $relances = [];
        $recouvrements = [];

        foreach ($creancesActives as $facture) {
            $dateEcheance = Carbon::parse($facture->date_echeance);
            $aujourdhui = Carbon::now();
            $joursRetard = max(0, $dateEcheance->diffInDays($aujourdhui, false));
            $joursRestants = max(0, $aujourdhui->diffInDays($dateEcheance, false));

            $totalPaye = $facture->acompte + $facture->paiements()->sum('montant');
            $resteAPayer = $facture->total_ttc - $totalPaye;

            $clientNom = $facture->client ? $facture->client->nom : 'Client inconnu';
            $delaiClient = $facture->client ? $facture->client->delai_echeance : 30;

            // Alertes pour échéances à venir (7 jours avant)
            if ($joursRestants <= 7 && $joursRestants > 0) {
                $alertes[] = [
                    'type' => 'echeance_proche',
                    'facture' => $facture->code_facture,
                    'client' => $clientNom,
                    'date_echeance' => $dateEcheance->format('Y-m-d'),
                    'jours_restants' => $joursRestants,
                    'montant' => $resteAPayer,
                    'message' => "Échéance dans {$joursRestants} jour(s)"
                ];
            }

            // Relances pour échéances en retard (1-30 jours)
            if ($joursRetard > 0 && $joursRetard <= 30) {
                $relances[] = [
                    'type' => 'relance',
                    'facture' => $facture->code_facture,
                    'client' => $clientNom,
                    'date_echeance' => $dateEcheance->format('Y-m-d'),
                    'jours_retard' => $joursRetard,
                    'montant' => $resteAPayer,
                    'message' => "En retard de {$joursRetard} jour(s)"
                ];
            }

            // Recouvrement pour échéances très en retard (>30 jours)
            if ($joursRetard > 30) {
                $recouvrements[] = [
                    'type' => 'recouvrement',
                    'facture' => $facture->code_facture,
                    'client' => $clientNom,
                    'date_echeance' => $dateEcheance->format('Y-m-d'),
                    'jours_retard' => $joursRetard,
                    'montant' => $resteAPayer,
                    'message' => "En retard de {$joursRetard} jour(s) - Recouvrement nécessaire"
                ];
            }
        }

        // Afficher les résultats
        if ($this->option('alertes') || empty($this->options())) {
            $this->info("\n📢 ALERTES ÉCHÉANCES PROCHES:");
            if (empty($alertes)) {
                $this->info("   Aucune alerte à générer");
            } else {
                foreach ($alertes as $alerte) {
                    $this->warn("   {$alerte['facture']} - {$alerte['client']}: {$alerte['message']} ({$alerte['montant']} FCFA)");
                }
            }
        }

        if ($this->option('relances')) {
            $this->info("\n📧 RELANCES À ENVOYER:");
            if (empty($relances)) {
                $this->info("   Aucune relance à envoyer");
            } else {
                foreach ($relances as $relance) {
                    $this->error("   {$relance['facture']} - {$relance['client']}: {$relance['message']} ({$relance['montant']} FCFA)");
                }
            }
        }

        $this->info("\n🚨 CRÉANCES EN RECOUVREMENT:");
        if (empty($recouvrements)) {
            $this->info("   Aucune créance en recouvrement");
        } else {
            foreach ($recouvrements as $recouvrement) {
                $this->error("   {$recouvrement['facture']} - {$recouvrement['client']}: {$recouvrement['message']} ({$recouvrement['montant']} FCFA)");
            }
        }

        // Statistiques
        $totalMontantAlertes = array_sum(array_column($alertes, 'montant'));
        $totalMontantRelances = array_sum(array_column($relances, 'montant'));
        $totalMontantRecouvrements = array_sum(array_column($recouvrements, 'montant'));

        $this->info("\n📊 STATISTIQUES:");
        $this->info("   Alertes: " . count($alertes) . " factures - " . number_format($totalMontantAlertes, 0, ',', ' ') . " FCFA");
        $this->info("   Relances: " . count($relances) . " factures - " . number_format($totalMontantRelances, 0, ',', ' ') . " FCFA");
        $this->info("   Recouvrements: " . count($recouvrements) . " factures - " . number_format($totalMontantRecouvrements, 0, ',', ' ') . " FCFA");

        // Log des résultats
        Log::info('Vérification des échéances terminée', [
            'alertes' => count($alertes),
            'relances' => count($relances),
            'recouvrements' => count($recouvrements),
            'total_montant' => $totalMontantAlertes + $totalMontantRelances + $totalMontantRecouvrements
        ]);

        $this->info("\n✅ Vérification terminée avec succès!");
    }
}
