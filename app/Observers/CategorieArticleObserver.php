<?php

namespace App\Observers;

use App\Models\Article;
use App\Models\CategorieArticle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategorieArticleObserver
{
    // Définir les comptes par type de catégorie
    private $comptesParType = [
        'marchandise' => '371',      // Marchandises
        'matiere_premiere' => '372', // Matières premières
        'produit_fini' => '373',     // Produits finis
        'emballage' => '374',        // Emballages
        'service' => '706',          // Services
        'autre' => '375',             // Autres
    ];

    /**
     * Handle the CategorieArticle "updated" event.
     */
    public function updated(CategorieArticle $categorieArticle): void
    {
        // Vérifier si le code a été modifié
        if ($categorieArticle->wasChanged('code')) {
            $this->mettreAJourArticlesLies($categorieArticle);
        }
    }

    /**
     * Mettre à jour les articles liés quand le code de la catégorie change
     */
    private function mettreAJourArticlesLies(CategorieArticle $categorie): void
    {
        $ancienCode = $categorie->getOriginal('code');
        $nouveauCode = $categorie->code;
        $ancienCompte = $categorie->getOriginal('compte_comptable');
        $nouveauCompte = $categorie->compte_comptable;

        // Récupérer les articles liés
        $articles = Article::where('categorie_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', $categorie->id))->get();

        if ($articles->isEmpty()) {
            Log::info("Aucun article à mettre à jour pour la catégorie {$categorie->libelle}");

            return;
        }

        // Démarrer une transaction
        DB::beginTransaction();

        try {
            Log::info("Début de la mise à jour des articles pour la catégorie {$categorie->libelle}");
            Log::info("Code: {$ancienCode} → {$nouveauCode}");
            Log::info("Compte: {$ancienCompte} → {$nouveauCompte}");

            $numeroArticle = 1;
            foreach ($articles as $article) {
                $ancienCodeArticle = $article->code;
                $ancienCompteArticle = $article->compte_comptable;

                // Générer nouveaux codes et comptes
                $nouveauCodeArticle = $this->genererNouveauCodeArticle($nouveauCode, $ancienCodeArticle);
                $nouveauCompteArticle = $this->genererNouveauCompteArticle($nouveauCompte, $numeroArticle);

                // Mettre à jour l'article
                $article->code = $nouveauCodeArticle;
                $article->compte = $nouveauCompteArticle;
                $article->compte_comptable = $nouveauCompteArticle;
                $article->save();

                Log::info("Article {$numeroArticle} mis à jour:");
                Log::info("  Code: {$ancienCodeArticle} → {$nouveauCodeArticle}");
                Log::info("  Compte: {$ancienCompteArticle} → {$nouveauCompteArticle}");

                $numeroArticle++;
            }

            // Valider la transaction
            DB::commit();

            Log::info("✅ Mise à jour terminée avec succès pour {$articles->count()} articles");

        } catch (\Exception $e) {
            // Annuler la transaction en cas d'erreur
            DB::rollBack();
            Log::error('❌ Erreur lors de la mise à jour des articles: '.$e->getMessage());
            throw $e;
        }
    }

    /**
     * Générer un nouveau code d'article
     */
    private function genererNouveauCodeArticle(string $nouveauCodeCategorie, string $ancienCodeArticle): string
    {
        // Extraire la référence et le suffixe de l'ancien code
        // Format: ANCIENCODE-REFERENCE-0001
        $parties = explode('-', $ancienCodeArticle);
        if (count($parties) >= 2) {
            $reference = $parties[1];

            return $nouveauCodeCategorie.'-'.$reference.'-0001';
        }

        return $ancienCodeArticle; // Fallback si format incorrect
    }

    /**
     * Générer un nouveau compte d'article
     */
    private function genererNouveauCompteArticle(string $nouveauCompteCategorie, int $numeroArticle): string
    {
        $suffixe = str_pad($numeroArticle, 3, '0', STR_PAD_LEFT);

        return $nouveauCompteCategorie.$suffixe;
    }

    /**
     * Handle the CategorieArticle "created" event.
     */
    public function created(CategorieArticle $categorieArticle): void
    {
        // Pas d'action nécessaire lors de la création
    }

    /**
     * Handle the CategorieArticle "deleted" event.
     */
    public function deleted(CategorieArticle $categorieArticle): void
    {
        // Pas d'action nécessaire lors de la suppression
    }

    /**
     * Handle the CategorieArticle "restored" event.
     */
    public function restored(CategorieArticle $categorieArticle): void
    {
        // Pas d'action nécessaire lors de la restauration
    }

    /**
     * Handle the CategorieArticle "force deleted" event.
     */
    public function forceDeleted(CategorieArticle $categorieArticle): void
    {
        // Pas d'action nécessaire lors de la suppression forcée
    }
}
