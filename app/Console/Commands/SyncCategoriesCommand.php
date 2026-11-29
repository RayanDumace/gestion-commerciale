<?php

namespace App\Console\Commands;

use App\Models\CategorieArticle;
use App\Models\CategorieMarchandise;
use App\Models\CategorieMP;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncCategoriesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'categories:sync {--force : Forcer la synchronisation même si des catégories existent déjà}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchroniser les catégories MP et marchandises avec la table categorie_articles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Début de la synchronisation des catégories...');

        try {
            DB::beginTransaction();

            // Synchroniser les catégories MP
            $this->syncCategoriesMP();

            // Synchroniser les catégories marchandises
            $this->syncCategoriesMarchandises();

            DB::commit();
            $this->info('✅ Synchronisation terminée avec succès !');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('❌ Erreur lors de la synchronisation : '.$e->getMessage());

            return 1;
        }

        return 0;
    }

    /**
     * Synchroniser les catégories MP
     */
    private function syncCategoriesMP()
    {
        $this->info('📦 Synchronisation des catégories MP...');

        $categoriesMP = CategorieMP::all();
        $count = 0;

        foreach ($categoriesMP as $categorieMP) {
            // Vérifier si une catégorie d'article existe déjà
            $categorieArticle = CategorieArticle::where('categorie_mp_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $categorieMP->id))->first();

            if (! $categorieArticle) {
                // Créer une nouvelle catégorie d'article
                $categorieArticle = new CategorieArticle;
            }

            // Synchroniser les données
            $categorieArticle->syncFromCategorieMP($categorieMP);
            $count++;

            $this->line("  ✓ {$categorieMP->libelle} synchronisée");
        }

        $this->info("📊 {$count} catégories MP synchronisées");
    }

    /**
     * Synchroniser les catégories marchandises
     */
    private function syncCategoriesMarchandises()
    {
        $this->info('🛍️ Synchronisation des catégories marchandises...');

        $categoriesMarchandises = CategorieMarchandise::all();
        $count = 0;

        foreach ($categoriesMarchandises as $categorieMarchandise) {
            // Vérifier si une catégorie d'article existe déjà
            $categorieArticle = CategorieArticle::where('categorie_marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categorie_marchandises', $categorieMarchandise->id))->first();

            if (! $categorieArticle) {
                // Créer une nouvelle catégorie d'article
                $categorieArticle = new CategorieArticle;
            }

            // Synchroniser les données
            $categorieArticle->syncFromCategorieMarchandise($categorieMarchandise);
            $count++;

            $this->line("  ✓ {$categorieMarchandise->libelle} synchronisée");
        }

        $this->info("📊 {$count} catégories marchandises synchronisées");
    }
}
