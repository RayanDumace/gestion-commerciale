<?php

namespace App\Console\Commands;

use App\Models\CategorieArticle;
use App\Models\CategorieMarchandise;
use App\Models\CategorieMP;
use App\Services\CategorieSyncService;
use Illuminate\Console\Command;

class SyncCategoriesUrgentCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'categories:sync-urgent';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronisation urgente de toutes les catégories pour résoudre les problèmes de clé étrangère';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚨 Synchronisation urgente des catégories...');

        try {
            $syncService = new CategorieSyncService;

            // 1. Synchroniser toutes les catégories MP
            $this->info('📦 Synchronisation des catégories MP...');
            $resultsMP = $syncService->syncAllCategoriesMP();
            $this->info("  ✓ {$resultsMP['success']} catégories MP synchronisées avec succès");
            if ($resultsMP['errors'] > 0) {
                $this->error("  ❌ {$resultsMP['errors']} erreurs lors de la synchronisation MP");
                foreach ($resultsMP['details'] as $detail) {
                    if ($detail['type'] === 'error') {
                        $this->error("    - {$detail['libelle']}: {$detail['message']}");
                    }
                }
            }

            // 2. Synchroniser toutes les catégories marchandises
            $this->info('🛍️ Synchronisation des catégories marchandises...');
            $resultsMarchandises = $syncService->syncAllCategoriesMarchandises();
            $this->info("  ✓ {$resultsMarchandises['success']} catégories marchandises synchronisées avec succès");
            if ($resultsMarchandises['errors'] > 0) {
                $this->error("  ❌ {$resultsMarchandises['errors']} erreurs lors de la synchronisation marchandises");
                foreach ($resultsMarchandises['details'] as $detail) {
                    if ($detail['type'] === 'error') {
                        $this->error("    - {$detail['libelle']}: {$detail['message']}");
                    }
                }
            }

            // 3. Afficher les statistiques
            $this->info("\n📊 Statistiques finales :");
            $stats = $syncService->getSyncStats();
            $this->info("  - Total catégories articles: {$stats['total_categories_articles']}");
            $this->info("  - Catégories MP synchronisées: {$stats['categories_mp_sync']}");
            $this->info("  - Catégories marchandises synchronisées: {$stats['categories_marchandises_sync']}");
            $this->info("  - Catégories manuelles: {$stats['categories_manuelles']}");
            $this->info("  - Total catégories MP: {$stats['total_categories_mp']}");
            $this->info("  - Total catégories marchandises: {$stats['total_categories_marchandises']}");

            // 4. Vérifier les correspondances
            $this->info("\n🔍 Vérification des correspondances :");

            // Vérifier les catégories MP
            $categoriesMP = CategorieMP::all();
            foreach ($categoriesMP as $catMP) {
                $catArticle = CategorieArticle::where('categorie_mp_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $catMP->id))->first();
                if ($catArticle) {
                    $this->info("  ✓ MP '{$catMP->libelle}' → Article '{$catArticle->libelle}' (ID: {$catArticle->id})");
                } else {
                    $this->error("  ❌ MP '{$catMP->libelle}' → Aucune correspondance trouvée");
                }
            }

            // Vérifier les catégories marchandises
            $categoriesMarchandises = CategorieMarchandise::all();
            foreach ($categoriesMarchandises as $catMarch) {
                $catArticle = CategorieArticle::where('categorie_marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categorie_marchandises', $catMarch->id))->first();
                if ($catArticle) {
                    $this->info("  ✓ Marchandise '{$catMarch->libelle}' → Article '{$catArticle->libelle}' (ID: {$catArticle->id})");
                } else {
                    $this->error("  ❌ Marchandise '{$catMarch->libelle}' → Aucune correspondance trouvée");
                }
            }

            $this->info("\n✅ Synchronisation terminée ! Le problème de clé étrangère devrait être résolu.");

        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de la synchronisation : '.$e->getMessage());
            $this->error('Trace : '.$e->getTraceAsString());

            return 1;
        }

        return 0;
    }
}
