<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Marchandise;
use App\Models\MatierePremiere;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ArticleSyncService
{
    /**
     * Synchronise un article vers sa source de production
     */
    public function syncToSource(Article $article)
    {
        try {
            DB::beginTransaction();

            // Synchroniser vers la matière première si applicable
            if ($article->source_sync === 'mp' && $article->matiere_premiere_id) {
                $this->syncToMatierePremiere($article);
            }

            // Synchroniser vers la marchandise si applicable
            if ($article->source_sync === 'marchandise' && $article->marchandise_id) {
                $this->syncToMarchandise($article);
            }

            // Mettre à jour le timestamp de synchronisation
            $article->update([
                'last_sync_at' => now(),
            ]);

            DB::commit();

            Log::info("Synchronisation inverse réussie pour l'article {$article->id} ({$article->nom})");

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la synchronisation inverse de l'article {$article->id}: ".$e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchronise vers une matière première
     */
    private function syncToMatierePremiere(Article $article)
    {
        // Trouver la matière première correspondante
        $matierePremiere = MatierePremiere::where('nom', $article->nom)
            ->orWhere('code', $article->code)
            ->first();

        if ($matierePremiere) {
            $matierePremiere->update([
                'nom' => $article->nom,
                'code' => $article->code,
                'description' => $article->description,
                'categorie_id' => $article->categorie_id,
                'unite' => $article->unite,
                'stock_min' => $article->stock_min,
                'actif' => $article->actif,
                // SUPPRIMÉ : stock_actuel, prix_achat_moyen, prix_vente, valeur_stock
            ]);
        }
    }

    /**
     * Synchronise vers une marchandise
     */
    private function syncToMarchandise(Article $article)
    {
        // Trouver la marchandise correspondante
        $marchandise = Marchandise::where('libelle', $article->nom)
            ->orWhere('code', $article->code)
            ->first();

        if ($marchandise) {
            $marchandise->update([
                'libelle' => $article->nom,
                'code' => $article->code,
                'description' => $article->description,
                'categorie_id' => $article->categorie_id,
                'unite_mesure' => $article->unite,
                'seuil_alerte' => $article->stock_min,
                'actif' => $article->actif,
                // SUPPRIMÉ : stock_actuel, prix_achat_moyen, prix_vente, valeur_stock
            ]);
        }
    }

    /**
     * Mappe l'unité vers l'unité de mesure
     */
    private function mapUniteToUniteMesure($unite)
    {
        $mapping = [
            'PIECE' => 'PIECE',
            'KG' => 'KG',
            'LITRE' => 'LITRE',
            'METRE' => 'METRE',
            'BOUTEILLE' => 'BOUTEILLE',
            'CARTON' => 'CARTON',
            'SACHET' => 'SACHET',
            'pièce' => 'PIECE',
            'kg' => 'KG',
            'litre' => 'LITRE',
            'mètre' => 'METRE',
            'boîte' => 'BOUTEILLE',
            'carton' => 'CARTON',
            'sachet' => 'SACHET',
        ];

        return $mapping[$unite] ?? 'PIECE';
    }

    /**
     * Vérifie si un article peut être synchronisé
     */
    public function canSync(Article $article): bool
    {
        return in_array($article->source_sync, ['mp', 'marchandise']) &&
            ($article->matiere_premiere_id || $article->marchandise_id);
    }

    /**
     * Obtient les informations de synchronisation
     */
    public function getSyncInfo(Article $article): array
    {
        if (! $this->canSync($article)) {
            return [
                'can_sync' => false,
                'message' => 'Cet article ne provient pas de la gestion de production',
            ];
        }

        $info = [
            'can_sync' => true,
            'source' => $article->source_sync,
            'last_sync' => $article->last_sync_at,
            'source_id' => null,
            'source_name' => null,
        ];

        if ($article->source_sync === 'mp' && $article->matiere_premiere_id) {
            $matierePremiere = MatierePremiere::find($article->matiere_premiere_id);
            if ($matierePremiere) {
                $info['source_id'] = $matierePremiere->id;
                $info['source_name'] = $matierePremiere->nom;
            }
        } elseif ($article->source_sync === 'marchandise' && $article->marchandise_id) {
            $marchandise = Marchandise::find($article->marchandise_id);
            if ($marchandise) {
                $info['source_id'] = $marchandise->id;
                $info['source_name'] = $marchandise->libelle;
            }
        }

        return $info;
    }

    /**
     * Synchronise une matière première vers un article
     */
    public function syncMatierePremiere(MatierePremiere $matierePremiere): Article
    {
        try {
            DB::beginTransaction();

            // D'abord, synchroniser la catégorie de la matière première vers la table des catégories d'articles
            $categorieSyncService = new \App\Services\CategorieSyncService;
            $categorieArticle = $categorieSyncService->syncCategorieMP($matierePremiere->categorie);

            // Trouver l'article correspondant
            $article = Article::where('source_sync', 'mp')
                ->where('matiere_premiere_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('matieres_premieres', $matierePremiere->id))
                ->first();

            if ($article) {
                // Mettre à jour l'article existant
                $article->update([
                    'nom' => $matierePremiere->nom,
                    'code' => $matierePremiere->code,
                    'description' => $matierePremiere->description,
                    'categorie_id' => $categorieArticle->id, // Utiliser l'ID de la catégorie d'article synchronisée
                    'unite' => $matierePremiere->unite,
                    'stock_min' => $matierePremiere->seuil_alerte,
                    'actif' => $matierePremiere->actif,
                    'taux_tva' => $matierePremiere->taux_tva,
                    'last_sync_at' => now(),
                    // SUPPRIMÉ : stock_actuel, prix_achat, prix_vente_ht, valeur_stock
                ]);
            } else {
                // Créer un nouvel article
                $article = Article::create([
                    'code' => $matierePremiere->code,
                    'nom' => $matierePremiere->nom,
                    'description' => $matierePremiere->description,
                    'categorie_id' => $categorieArticle->id, // Utiliser l'ID de la catégorie d'article synchronisée
                    'unite' => $matierePremiere->unite,
                    'type' => 'matiere_premiere',
                    'taux_tva' => $matierePremiere->taux_tva,
                    'actif' => $matierePremiere->actif,
                    'remise' => 0,
                    'source_sync' => 'mp',
                    'matiere_premiere_id' => $matierePremiere->id,
                    'last_sync_at' => now(),
                    // SUPPRIMÉ : stock_actuel, prix_achat, prix_vente_ht, valeur_stock
                ]);
            }

            DB::commit();

            Log::info("Matière première {$matierePremiere->id} synchronisée vers l'article {$article->id}");

            return $article;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la synchronisation de la matière première {$matierePremiere->id}: ".$e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchronise une marchandise vers un article
     */
    public function syncMarchandise(Marchandise $marchandise): Article
    {
        try {
            DB::beginTransaction();

            // D'abord, synchroniser la catégorie de la marchandise vers la table des catégories d'articles
            $categorieSyncService = new \App\Services\CategorieSyncService;
            $categorieArticle = $categorieSyncService->syncCategorieMarchandise($marchandise->categorie);

            // Trouver l'article correspondant
            $article = Article::where('source_sync', 'marchandise')
                ->where('marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('marchandises', $marchandise->id))
                ->first();

            if ($article) {
                // Mettre à jour l'article existant
                $article->update([
                    'nom' => $marchandise->libelle,
                    'code' => $marchandise->code,
                    'description' => $marchandise->description,
                    'categorie_id' => $categorieArticle->id, // Utiliser l'ID de la catégorie d'article synchronisée
                    'unite' => $marchandise->unite_mesure,
                    'stock_min' => $marchandise->seuil_alerte,
                    'actif' => $marchandise->actif,
                    'taux_tva' => $marchandise->taux_tva,
                    'last_sync_at' => now(),
                    // SUPPRIMÉ : stock_actuel, prix_achat, prix_vente_ht, valeur_stock
                ]);
            } else {
                // Créer un nouvel article
                $article = Article::create([
                    'code' => $marchandise->code,
                    'nom' => $marchandise->libelle,
                    'description' => $marchandise->description,
                    'categorie_id' => $categorieArticle->id, // Utiliser l'ID de la catégorie d'article synchronisée
                    'unite' => $marchandise->unite_mesure,
                    'type' => 'marchandise',
                    'taux_tva' => $marchandise->taux_tva,
                    'actif' => $marchandise->actif,
                    'remise' => 0,
                    'source_sync' => 'marchandise',
                    'marchandise_id' => $marchandise->id,
                    'last_sync_at' => now(),
                    // SUPPRIMÉ : stock_actuel, prix_achat, prix_vente_ht, valeur_stock
                ]);
            }

            DB::commit();

            Log::info("Marchandise {$marchandise->id} synchronisée vers l'article {$article->id}");

            return $article;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la synchronisation de la marchandise {$marchandise->id}: ".$e->getMessage());
            throw $e;
        }
    }

    /**
     * Mappe l'unité de mesure vers l'unité
     */
    private function mapUniteMesureToUnite($uniteMesure)
    {
        $mapping = [
            'PIECE' => 'PIECE',
            'KG' => 'KG',
            'LITRE' => 'LITRE',
            'METRE' => 'METRE',
            'BOUTEILLE' => 'BOUTEILLE',
            'CARTON' => 'CARTON',
            'SACHET' => 'SACHET',
        ];

        return $mapping[$uniteMesure] ?? 'PIECE';
    }

    /**
     * Génère un code d'article basé sur le code source
     */
    private function genererCodeArticle($codeSource)
    {
        return 'ART-'.$codeSource;
    }
}
