<?php

namespace App\Services;

use App\Models\CategorieMP;
use App\Models\CategorieMarchandise;
use App\Models\CategorieArticle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategorieSyncService
{
    /**
     * Synchroniser une catégorie MP avec la table categorie_articles
     */
    public function syncCategorieMP(CategorieMP $categorieMP): CategorieArticle
    {
        try {
            // Chercher si une catégorie d'article existe déjà pour cette catégorie MP
            $categorieArticle = CategorieArticle::where('categorie_mp_id', $categorieMP->id)->first();

            if (!$categorieArticle) {
                // Créer une nouvelle catégorie d'article
                $categorieArticle = new CategorieArticle();
            }

            // Synchroniser les données
            $categorieArticle->syncFromCategorieMP($categorieMP);

            Log::info('Catégorie MP synchronisée', [
                'categorie_mp_id' => $categorieMP->id,
                'categorie_article_id' => $categorieArticle->id,
                'libelle' => $categorieMP->libelle
            ]);

            return $categorieArticle;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la synchronisation de la catégorie MP', [
                'categorie_mp_id' => $categorieMP->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Synchroniser une catégorie marchandise avec la table categorie_articles
     */
    public function syncCategorieMarchandise(CategorieMarchandise $categorieMarchandise): CategorieArticle
    {
        try {
            // Chercher si une catégorie d'article existe déjà pour cette catégorie marchandise
            $categorieArticle = CategorieArticle::where('categorie_marchandise_id', $categorieMarchandise->id)->first();

            if (!$categorieArticle) {
                // Créer une nouvelle catégorie d'article
                $categorieArticle = new CategorieArticle();
            }

            // Synchroniser les données
            $categorieArticle->syncFromCategorieMarchandise($categorieMarchandise);

            Log::info('Catégorie marchandise synchronisée', [
                'categorie_marchandise_id' => $categorieMarchandise->id,
                'categorie_article_id' => $categorieArticle->id,
                'libelle' => $categorieMarchandise->libelle
            ]);

            return $categorieArticle;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la synchronisation de la catégorie marchandise', [
                'categorie_marchandise_id' => $categorieMarchandise->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Synchroniser toutes les catégories MP existantes
     */
    public function syncAllCategoriesMP(): array
    {
        $results = [
            'success' => 0,
            'errors' => 0,
            'details' => []
        ];

        $categoriesMP = CategorieMP::all();

        foreach ($categoriesMP as $categorieMP) {
            try {
                $this->syncCategorieMP($categorieMP);
                $results['success']++;
                $results['details'][] = [
                    'type' => 'success',
                    'libelle' => $categorieMP->libelle,
                    'message' => 'Synchronisée avec succès'
                ];
            } catch (\Exception $e) {
                $results['errors']++;
                $results['details'][] = [
                    'type' => 'error',
                    'libelle' => $categorieMP->libelle,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Synchroniser toutes les catégories marchandises existantes
     */
    public function syncAllCategoriesMarchandises(): array
    {
        $results = [
            'success' => 0,
            'errors' => 0,
            'details' => []
        ];

        $categoriesMarchandises = CategorieMarchandise::all();

        foreach ($categoriesMarchandises as $categorieMarchandise) {
            try {
                $this->syncCategorieMarchandise($categorieMarchandise);
                $results['success']++;
                $results['details'][] = [
                    'type' => 'success',
                    'libelle' => $categorieMarchandise->libelle,
                    'message' => 'Synchronisée avec succès'
                ];
            } catch (\Exception $e) {
                $results['errors']++;
                $results['details'][] = [
                    'type' => 'error',
                    'libelle' => $categorieMarchandise->libelle,
                    'message' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Obtenir les statistiques de synchronisation
     */
    public function getSyncStats(): array
    {
        return [
            'total_categories_articles' => CategorieArticle::count(),
            'categories_mp_sync' => CategorieArticle::whereNotNull('categorie_mp_id')->count(),
            'categories_marchandises_sync' => CategorieArticle::whereNotNull('categorie_marchandise_id')->count(),
            'categories_manuelles' => CategorieArticle::whereNull('categorie_mp_id')->whereNull('categorie_marchandise_id')->count(),
            'total_categories_mp' => CategorieMP::count(),
            'total_categories_marchandises' => CategorieMarchandise::count(),
            'derniere_sync' => CategorieArticle::max('last_sync_at')
        ];
    }

    /**
     * Nettoyer les catégories d'articles orphelines
     */
    public function cleanupOrphanedCategories(): array
    {
        $results = [
            'deleted' => 0,
            'errors' => 0
        ];

        // Trouver les catégories d'articles qui référencent des catégories MP supprimées
        $orphanedMP = CategorieArticle::whereNotNull('categorie_mp_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('categories_mp')
                    ->whereRaw('categories_mp.id = categorie_articles.categorie_mp_id');
            })
            ->get();

        foreach ($orphanedMP as $categorie) {
            try {
                $categorie->delete();
                $results['deleted']++;
            } catch (\Exception $e) {
                $results['errors']++;
                Log::error('Erreur lors de la suppression de la catégorie orpheline MP', [
                    'categorie_id' => $categorie->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Trouver les catégories d'articles qui référencent des catégories marchandises supprimées
        $orphanedMarchandises = CategorieArticle::whereNotNull('categorie_marchandise_id')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('categorie_marchandises')
                    ->whereRaw('categorie_marchandises.id = categorie_articles.categorie_marchandise_id');
            })
            ->get();

        foreach ($orphanedMarchandises as $categorie) {
            try {
                $categorie->delete();
                $results['deleted']++;
            } catch (\Exception $e) {
                $results['errors']++;
                Log::error('Erreur lors de la suppression de la catégorie orpheline marchandise', [
                    'categorie_id' => $categorie->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }
}
