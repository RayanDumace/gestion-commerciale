<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SortieStock;
use App\Models\LigneSortieStock;
use App\Models\FactureVenteDirect;
use App\Models\LigneFactureVenteDirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CorrigerQuantitesSortiesStock extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sorties-stock:corriger-quantites {--facture= : Numéro de facture spécifique à corriger}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Corrige les quantités incorrectes dans les lignes de sortie de stock liées aux factures de vente directe';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔧 Début de la correction des quantités de sorties de stock...');

        // Récupérer toutes les sorties de stock liées à des factures de vente directe
        $query = SortieStock::where('motif', 'LIKE', 'Vente directe - Facture %')
            ->with(['lignes.article']);

        if ($this->option('facture')) {
            $codeFacture = $this->option('facture');
            $query->where('numero', 'SD-' . $codeFacture);
            $this->info("📋 Correction pour la facture : {$codeFacture}");
        }

        $sorties = $query->get();

        if ($sorties->isEmpty()) {
            $this->warn('⚠️  Aucune sortie de stock trouvée.');
            return 0;
        }

        $this->info("📊 Nombre de sorties à traiter : {$sorties->count()}");

        $corrigees = 0;
        $erreurs = 0;

        DB::beginTransaction();
        try {
            foreach ($sorties as $sortie) {
                // Extraire le code de facture du numéro de sortie (SD-FV0107251228080216 -> FV0107251228080216)
                $codeFacture = str_replace('SD-', '', $sortie->numero);
                
                // Trouver la facture correspondante
                $facture = FactureVenteDirect::where('code_facture', $codeFacture)
                    ->with('lignes')
                    ->first();

                if (!$facture) {
                    $this->warn("⚠️  Facture non trouvée pour : {$codeFacture}");
                    $erreurs++;
                    continue;
                }

                $this->line("📄 Traitement de la facture : {$codeFacture}");

                // Pour chaque ligne de sortie, trouver la ligne de facture correspondante
                foreach ($sortie->lignes as $ligneSortie) {
                    // Trouver la ligne de facture correspondante par article_id
                    $ligneFacture = $facture->lignes->firstWhere('article_id', $ligneSortie->article_id);

                    if (!$ligneFacture) {
                        $this->warn("  ⚠️  Ligne de facture non trouvée pour l'article ID : {$ligneSortie->article_id}");
                        $erreurs++;
                        continue;
                    }

                    // Calculer la quantité réelle correcte
                    $prixPour = $ligneFacture->prix_pour ?? 'pack';
                    $multiplicateur = floatval($ligneFacture->multiplicateur ?? 1);
                    
                    if ($prixPour === 'pack') {
                        // Si le multiplicateur est 1 (défaut), utiliser 24 (1 pack = 24 pièces)
                        $multiplicateurPack = ($multiplicateur == 1) ? 24 : $multiplicateur;
                        $quantiteReelle = $ligneFacture->quantite * $multiplicateurPack;
                    } else {
                        // Prix pour 1 pièce, multiplicateur × quantité = nombre de pièces
                        $quantiteReelle = $ligneFacture->quantite * $multiplicateur;
                    }

                    // Vérifier si la quantité doit être corrigée
                    if (abs($ligneSortie->quantite - $quantiteReelle) > 0.01) {
                        $ancienneQuantite = $ligneSortie->quantite;
                        
                        // Mettre à jour la quantité
                        $ligneSortie->update(['quantite' => $quantiteReelle]);
                        
                        $this->info("  ✅ Article '{$ligneSortie->article->nom}' : {$ancienneQuantite} → {$quantiteReelle} pièces");
                        $corrigees++;
                    } else {
                        $this->line("  ✓ Article '{$ligneSortie->article->nom}' : {$ligneSortie->quantite} pièces (déjà correct)");
                    }
                }
            }

            DB::commit();
            $this->info("\n✅ Correction terminée avec succès !");
            $this->info("📊 Lignes corrigées : {$corrigees}");
            if ($erreurs > 0) {
                $this->warn("⚠️  Erreurs rencontrées : {$erreurs}");
            }

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Erreur lors de la correction : " . $e->getMessage());
            Log::error('Erreur correction quantités sorties stock', [
                'erreur' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}

