<?php

namespace App\Services;

use App\Models\Article;
use App\Models\MatierePremiere;
use App\Models\Marchandise;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ArticleReverseSyncService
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
                'last_sync_at' => now()
            ]);

            DB::commit();

            Log::info("Synchronisation inverse réussie pour l'article {$article->id} ({$article->nom})");

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Erreur lors de la synchronisation inverse de l'article {$article->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchronise vers une matière première
     */
    public function syncToMatierePremiere(Article $article)
    {
        $matierePremiere = MatierePremiere::find($article->matiere_premiere_id);

        if (!$matierePremiere) {
            throw new \Exception("Matière première {$article->matiere_premiere_id} introuvable");
        }

        // Mapper les champs de l'article vers la matière première
        $updateData = [
            'nom' => $article->nom,
            'description' => $article->description,
            'unite_mesure' => $this->mapUniteToUniteMesure($article->unite),
            'compte_comptable' => $article->compte_comptable,
            'taux_tva' => $article->taux_tva,
            'actif' => $article->actif,
            'responsable_id' => $article->responsable_id,
            'seuil_alerte' => $article->seuil_alerte ?? 0, // Valeur par défaut si null
            'conditions_stockage' => $article->conditions_stockage,
            // SUPPRIMÉ : stock_actuel, prix_achat_moyen, prix_vente, valeur_stock
        ];

        // Filtrer les valeurs null pour éviter les erreurs de contrainte
        $updateData = array_filter($updateData, function ($value) {
            return $value !== null;
        });

        $matierePremiere->update($updateData);

        Log::info("Matière première {$matierePremiere->id} synchronisée depuis l'article {$article->id}");
    }

    /**
     * Synchronise vers une marchandise
     */
    public function syncToMarchandise(Article $article)
    {
        $marchandise = Marchandise::find($article->marchandise_id);

        if (!$marchandise) {
            throw new \Exception("Marchandise {$article->marchandise_id} introuvable");
        }

        // Mapper les champs de l'article vers la marchandise
        $updateData = [
            'libelle' => $article->nom,
            'description' => $article->description,
            'unite_mesure' => $this->mapUniteToUniteMesure($article->unite),
            'compte_comptable' => $article->compte_comptable,
            'taux_tva' => $article->taux_tva,
            'actif' => $article->actif,
            'niveau_criticite' => $article->niveau_criticite ?? 'MOYEN', // Valeur par défaut si null
            'delai_production_jours' => $article->delai_production_jours ?? 0, // Valeur par défaut si null
            'cout_production_standard' => $article->cout_production_standard ?? 0, // Valeur par défaut si null
            'marge_beneficiaire' => $article->marge_beneficiaire ?? 0, // Valeur par défaut si null
            // SUPPRIMÉ : stock_actuel, prix_achat_moyen, prix_vente, valeur_stock
        ];

        // Filtrer les valeurs null pour éviter les erreurs de contrainte
        $updateData = array_filter($updateData, function ($value) {
            return $value !== null;
        });

        $marchandise->update($updateData);

        Log::info("Marchandise {$marchandise->id} synchronisée depuis l'article {$article->id}");
    }

    /**
     * Mappe l'unité vers l'unité de mesure
     */
    private function mapUniteToUniteMesure($unite)
    {
        $mapping = [
            'kg' => 'kg',
            'g' => 'g',
            'l' => 'l',
            'ml' => 'ml',
            'pcs' => 'pcs',
            'm' => 'm',
            'cm' => 'cm',
            'm²' => 'm²',
            'm³' => 'm³'
        ];

        return $mapping[$unite] ?? $unite;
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
        if (!$this->canSync($article)) {
            return [
                'can_sync' => false,
                'message' => 'Cet article ne provient pas de la gestion de production'
            ];
        }

        $info = [
            'can_sync' => true,
            'source' => $article->source_sync,
            'last_sync' => $article->last_sync_at,
            'source_id' => null,
            'source_name' => null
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
}
