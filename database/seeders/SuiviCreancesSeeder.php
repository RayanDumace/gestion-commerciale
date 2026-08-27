<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FactureVenteDirect;
use App\Models\SuiviCreance;
use App\Models\AlerteCreance;
use App\Models\Paiement;
use Illuminate\Support\Facades\DB;

class SuiviCreancesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🚀 Début de la migration des données vers le suivi avancé des créances...');

        // 1. Migrer les proformas validés vers suivi_creances
        $this->migrerSuiviCreances();

        // 2. Créer les alertes pour les créances en retard
        $this->creerAlertes();

        // 3. Mettre à jour les paiements existants
        $this->mettreAJourPaiements();

        // 4. Afficher les statistiques
        $this->afficherStatistiques();

        $this->command->info('✅ Migration terminée avec succès !');
    }

    private function migrerSuiviCreances(): void
    {
        $this->command->info('📊 Migration des proformas validés vers suivi_creances...');

        $proformasValides = FactureVenteDirect::where('type_facture', 'proforma')
            ->where('statut', 'validée')
            ->with(['client', 'paiements'])
            ->get();

        $this->command->info("Trouvé {$proformasValides->count()} proformas validés");

        $creancesMigrees = 0;

        foreach ($proformasValides as $proforma) {
            try {
                // Calculer les montants
                $totalPaye = $proforma->acompte + $proforma->paiements()->sum('montant');
                $resteAPayer = $proforma->total_ttc - $totalPaye;
                $pourcentagePaye = $proforma->total_ttc > 0 ? (($proforma->acompte + $proforma->paiements()->sum('montant')) / $proforma->total_ttc) * 100 : 0;

                // Déterminer le statut
                $statutSuivi = 'actif';
                if ($resteAPayer <= 0) {
                    $statutSuivi = 'solde';
                } elseif ($proforma->date_echeance && $proforma->date_echeance < now()) {
                    $joursRetard = now()->diffInDays($proforma->date_echeance, false);
                    if ($joursRetard > 30) {
                        $statutSuivi = 'recouvrement';
                    } else {
                        $statutSuivi = 'en_retard';
                    }
                }

                // Dernier paiement
                $dernierPaiement = $proforma->paiements()->latest()->first();
                $dateDernierPaiement = $dernierPaiement ? $dernierPaiement->date_paiement : null;

                // Créer ou mettre à jour le suivi
                SuiviCreance::updateOrCreate(
                    ['facture_id' => $proforma->id],
                    [
                        'client_id' => $proforma->client_id ?? 1, // Client par défaut si null
                        'montant_initial' => $proforma->total_ttc,
                        'acompte_initial' => $proforma->acompte,
                        'montant_restant' => $resteAPayer,
                        'pourcentage_paye' => $pourcentagePaye,
                        'statut_suivi' => $statutSuivi,
                        'date_dernier_paiement' => $dateDernierPaiement,
                        'nombre_relances' => 0,
                        'nombre_rappel' => 0,
                    ]
                );

                $creancesMigrees++;
                $this->command->info("✅ Proforma {$proforma->code_facture} migré (Statut: {$statutSuivi})");
            } catch (\Exception $e) {
                $this->command->error("❌ Erreur lors de la migration du proforma {$proforma->code_facture}: " . $e->getMessage());
            }
        }

        $this->command->info("✅ {$creancesMigrees} créances migrées avec succès");
    }

    private function creerAlertes(): void
    {
        $this->command->info('🔔 Création des alertes pour les créances en retard...');

        $creancesEnRetard = SuiviCreance::whereIn('statut_suivi', ['en_retard', 'recouvrement'])
            ->with('facture')
            ->get();

        $alertesCreees = 0;

        foreach ($creancesEnRetard as $suivi) {
            try {
                $facture = $suivi->facture;
                if (!$facture || !$facture->date_echeance) continue;

                $joursRetard = now()->diffInDays($facture->date_echeance, false);
                $typeAlerte = $joursRetard > 30 ? 'recouvrement' : 'relance';

                // Vérifier si l'alerte existe déjà
                $alerteExiste = AlerteCreance::where('creance_id', $facture->id)
                    ->where('type_alerte', $typeAlerte)
                    ->whereDate('date_alerte', now())
                    ->exists();

                if (!$alerteExiste) {
                    AlerteCreance::create([
                        'creance_id' => $facture->id,
                        'type_alerte' => $typeAlerte,
                        'date_alerte' => now(),
                        'date_echeance' => $facture->date_echeance,
                        'montant_du' => $suivi->montant_restant,
                        'jours_retard' => abs($joursRetard),
                        'statut_alerte' => 'envoyee',
                        'mode_envoi' => 'email',
                        'contenu_message' => "Relance automatique pour créance en retard de " . abs($joursRetard) . " jours - {$facture->code_facture}",
                    ]);

                    $alertesCreees++;
                }
            } catch (\Exception $e) {
                $this->command->error("❌ Erreur lors de la création de l'alerte pour la créance {$suivi->facture_id}: " . $e->getMessage());
            }
        }

        $this->command->info("✅ {$alertesCreees} alertes créées");
    }

    private function mettreAJourPaiements(): void
    {
        $this->command->info('💰 Mise à jour des paiements existants...');

        $paiements = Paiement::with('facture')->get();
        $paiementsMisAJour = 0;

        foreach ($paiements as $paiement) {
            try {
                $facture = $paiement->facture;
                if (!$facture) continue;

                // Calculer les montants avant/après
                $paiementsAvant = $facture->paiements()
                    ->where('created_at', '<', $paiement->created_at)
                    ->sum('montant');

                $montantAvantPaiement = $facture->acompte + $paiementsAvant;
                $montantApresPaiement = $montantAvantPaiement + $paiement->montant;
                $resteAvantPaiement = $facture->total_ttc - $montantAvantPaiement;
                $resteApresPaiement = $facture->total_ttc - $montantApresPaiement;

                // Déterminer le type de paiement
                $typePaiement = 'paiement_partiel';
                if ($resteApresPaiement <= 0) {
                    $typePaiement = 'paiement_final';
                } elseif ($paiement->montant == $facture->acompte) {
                    $typePaiement = 'acompte';
                }

                // Mettre à jour le paiement
                $paiement->update([
                    'type_paiement' => $typePaiement,
                    'montant_avant_paiement' => $montantAvantPaiement,
                    'montant_apres_paiement' => $montantApresPaiement,
                    'reste_a_payer_avant' => $resteAvantPaiement,
                    'reste_a_payer_apres' => $resteApresPaiement
                ]);

                $paiementsMisAJour++;
            } catch (\Exception $e) {
                $this->command->error("❌ Erreur lors de la mise à jour du paiement {$paiement->id}: " . $e->getMessage());
            }
        }

        $this->command->info("✅ {$paiementsMisAJour} paiements mis à jour");
    }

    private function afficherStatistiques(): void
    {
        $this->command->info('📊 Statistiques du suivi avancé des créances:');

        // Statistiques du suivi
        $statsSuivi = DB::table('suivi_creances')->selectRaw('
            COUNT(*) as total_creances,
            SUM(CASE WHEN statut_suivi = "actif" THEN 1 ELSE 0 END) as actives,
            SUM(CASE WHEN statut_suivi = "en_retard" THEN 1 ELSE 0 END) as en_retard,
            SUM(CASE WHEN statut_suivi = "recouvrement" THEN 1 ELSE 0 END) as recouvrement,
            SUM(CASE WHEN statut_suivi = "solde" THEN 1 ELSE 0 END) as soldees,
            SUM(montant_restant) as total_restant,
            AVG(pourcentage_paye) as pourcentage_moyen_paye
        ')->first();

        $this->command->info("📈 SUIVI DES CRÉANCES:");
        $this->command->info("  - Total créances : {$statsSuivi->total_creances}");
        $this->command->info("  - Créances actives : {$statsSuivi->actives}");
        $this->command->info("  - En retard : {$statsSuivi->en_retard}");
        $this->command->info("  - En recouvrement : {$statsSuivi->recouvrement}");
        $this->command->info("  - Soldées : {$statsSuivi->soldees}");
        $this->command->info("  - Montant total restant : " . number_format($statsSuivi->total_restant, 0, ',', ' ') . " FCFA");
        $this->command->info("  - Pourcentage moyen payé : " . round($statsSuivi->pourcentage_moyen_paye, 1) . "%");

        // Statistiques des alertes
        $totalAlertes = DB::table('alertes_creances')->count();
        $rappels = DB::table('alertes_creances')->where('type_alerte', 'rappel')->count();
        $relances = DB::table('alertes_creances')->where('type_alerte', 'relance')->count();
        $recouvrements = DB::table('alertes_creances')->where('type_alerte', 'recouvrement')->count();
        $envoyees = DB::table('alertes_creances')->where('statut_alerte', 'envoyee')->count();
        $lues = DB::table('alertes_creances')->where('statut_alerte', 'lue')->count();
        $traitees = DB::table('alertes_creances')->where('statut_alerte', 'traitee')->count();

        $this->command->info("\n📈 ALERTES:");
        $this->command->info("  - Total alertes : {$totalAlertes}");
        $this->command->info("  - Rappels : {$rappels}");
        $this->command->info("  - Relances : {$relances}");
        $this->command->info("  - Recouvrements : {$recouvrements}");
        $this->command->info("  - Envoyées : {$envoyees}");
        $this->command->info("  - Lues : {$lues}");
        $this->command->info("  - Traitées : {$traitees}");
    }
}
