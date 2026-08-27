<?php

namespace App\Services;

use App\Models\CategorieArticle;
use App\Models\CategorieMP;
use App\Models\CategorieMarchandise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategorieArticleSyncService
{
    /**
     * Synchronise une catégorie d'article vers sa source de production
     */
    public function syncToSource(CategorieArticle $categorieArticle)
    {
        try {
            DB::beginTransaction();

            // Synchroniser vers la catégorie MP si applicable
            if ($categorieArticle->source_sync === 'mp' && $categorieArticle->categorie_mp_id) {
                $this->syncToCategorieMP($categorieArticle);
            }

            // Synchroniser vers la catégorie marchandise si applicable
            if ($categorieArticle->source_sync === 'marchandise' && $categorieArticle->categorie_marchandise_id) {
                $this->syncToCategorieMarchandise($categorieArticle);
            }

            // Mettre à jour le timestamp de synchronisation
            $categorieArticle->update([
                'last_sync_at' => now()
            ]);

            DB::commit();

            Log::info("Synchronisation inverse réussie pour la catégorie d'article {$categorieArticle->id} ({$categorieArticle->libelle})");

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la synchronisation inverse de la catégorie d'article {$categorieArticle->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchronise vers une catégorie MP
     */
    private function syncToCategorieMP(CategorieArticle $categorieArticle)
    {
        $categorieMP = CategorieMP::find($categorieArticle->categorie_mp_id);

        if (!$categorieMP) {
            throw new \Exception("Catégorie MP {$categorieArticle->categorie_mp_id} introuvable");
        }

        // Mapper les champs de la catégorie d'article vers la catégorie MP
        $categorieMP->update([
            'code' => $categorieArticle->code,
            'libelle' => $categorieArticle->libelle,
            'description' => $categorieArticle->description,
            'unite_mesure' => $this->mapConditionnementToUniteMesure($categorieArticle->conditionnement),
            'compte_comptable' => $categorieArticle->compte_comptable,
            'taux_tva' => $categorieArticle->taux_tva,
            'actif' => $categorieArticle->actif,
            'responsable_id' => $categorieArticle->responsable_id,
            'seuil_alerte' => $categorieArticle->seuil_alerte,
            'conditions_stockage' => $categorieArticle->conditions_stockage,
            'tags' => $categorieArticle->tags,
            'notes_internes' => $categorieArticle->notes_internes,
        ]);

        Log::info("Catégorie MP {$categorieMP->id} synchronisée depuis la catégorie d'article {$categorieArticle->id}");
    }

    /**
     * Synchronise vers une catégorie marchandise
     */
    private function syncToCategorieMarchandise(CategorieArticle $categorieArticle)
    {
        $categorieMarchandise = CategorieMarchandise::find($categorieArticle->categorie_marchandise_id);

        if (!$categorieMarchandise) {
            throw new \Exception("Catégorie marchandise {$categorieArticle->categorie_marchandise_id} introuvable");
        }

        // Mapper les champs de la catégorie d'article vers la catégorie marchandise
        $categorieMarchandise->update([
            'code' => $categorieArticle->code,
            'libelle' => $categorieArticle->libelle,
            'description' => $categorieArticle->description,
            'unite_mesure' => $this->mapConditionnementToUniteMesure($categorieArticle->conditionnement),
            'compte_comptable' => $categorieArticle->compte_comptable,
            'taux_tva' => $categorieArticle->taux_tva,
            'actif' => $categorieArticle->actif,
            'type_produit' => $categorieArticle->type_produit,
            'niveau_criticite' => $categorieArticle->niveau_criticite,
            'delai_production_jours' => $categorieArticle->delai_production_jours,
            'cout_production_standard' => $categorieArticle->cout_production_standard,
            'marge_beneficiaire' => $categorieArticle->marge_beneficiaire,
        ]);

        Log::info("Catégorie marchandise {$categorieMarchandise->id} synchronisée depuis la catégorie d'article {$categorieArticle->id}");
    }

    /**
     * Mappe le conditionnement vers l'unité de mesure
     */
    private function mapConditionnementToUniteMesure($conditionnement)
    {
        $mapping = [
            'pièce' => 'PIECE',
            'kg' => 'KG',
            'litre' => 'LITRE',
            'mètre' => 'METRE',
            'boîte' => 'BOUTEILLE',
            'carton' => 'CARTON',
            'sachet' => 'SACHET',
            'autre' => 'PIECE'
        ];

        return $mapping[$conditionnement] ?? 'PIECE';
    }

    /**
     * Vérifie si une catégorie d'article peut être synchronisée
     */
    public function canSync(CategorieArticle $categorieArticle): bool
    {
        return in_array($categorieArticle->source_sync, ['mp', 'marchandise']) &&
            ($categorieArticle->categorie_mp_id || $categorieArticle->categorie_marchandise_id);
    }

    /**
     * Obtient les informations de synchronisation
     */
    public function getSyncInfo(CategorieArticle $categorieArticle): array
    {
        if (!$this->canSync($categorieArticle)) {
            return [
                'can_sync' => false,
                'message' => 'Cette catégorie ne provient pas de la gestion de production'
            ];
        }

        $info = [
            'can_sync' => true,
            'source' => $categorieArticle->source_sync,
            'last_sync' => $categorieArticle->last_sync_at,
            'source_id' => null,
            'source_name' => null
        ];

        if ($categorieArticle->source_sync === 'mp' && $categorieArticle->categorie_mp_id) {
            $categorieMP = CategorieMP::find($categorieArticle->categorie_mp_id);
            if ($categorieMP) {
                $info['source_id'] = $categorieMP->id;
                $info['source_name'] = $categorieMP->libelle;
            }
        } elseif ($categorieArticle->source_sync === 'marchandise' && $categorieArticle->categorie_marchandise_id) {
            $categorieMarchandise = CategorieMarchandise::find($categorieArticle->categorie_marchandise_id);
            if ($categorieMarchandise) {
                $info['source_id'] = $categorieMarchandise->id;
                $info['source_name'] = $categorieMarchandise->libelle;
            }
        }

        return $info;
    }
}
