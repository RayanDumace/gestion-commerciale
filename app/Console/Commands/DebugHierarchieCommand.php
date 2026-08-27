<?php

namespace App\Console\Commands;

use App\Models\CategorieMP;
use Illuminate\Console\Command;

class DebugHierarchieCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'debug:hierarchie {--categorie-id= : ID de la catégorie à tester}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Diagnostiquer les problèmes de hiérarchie des catégories';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Diagnostic de la hiérarchie des catégories MP...');

        try {
            // 1. Afficher toutes les catégories avec leur hiérarchie
            $this->info("\n1. Hiérarchie actuelle des catégories MP :");
            $categories = CategorieMP::with('categorieParente')->orderBy('id')->get();

            foreach ($categories as $cat) {
                $parente = $cat->categorieParente ? $cat->categorieParente->libelle : 'Aucune';
                $this->line("   ID {$cat->id}: {$cat->libelle} → Parente: {$parente}");
            }

            $this->info("\n2. Vérification des boucles potentielles :");

            // 2. Vérifier chaque catégorie pour les boucles
            foreach ($categories as $categorie) {
                $this->line("   Vérification de la catégorie '{$categorie->libelle}' (ID: {$categorie->id})...");

                // Simuler la logique du contrôleur
                $descendants = $this->getDescendants($categorie);
                $this->line("     Descendants : " . implode(', ', $descendants));

                // Vérifier si cette catégorie peut être parente d'elle-même
                if (in_array($categorie->id, $descendants)) {
                    $this->error("     ❌ BOUCLE DÉTECTÉE : Cette catégorie est dans ses propres descendants !");
                } else {
                    $this->info("     ✅ Aucune boucle détectée");
                }
            }

            $this->info("\n3. Test de la méthode peutEtreParente :");

            // 3. Tester la méthode peutEtreParente pour chaque combinaison
            foreach ($categories as $categorie) {
                foreach ($categories as $parentePotentielle) {
                    if ($categorie->id !== $parentePotentielle->id) {
                        $peutEtre = $this->peutEtreParente($categorie, $parentePotentielle->id);
                        if (!$peutEtre) {
                            $this->warn("   ❌ {$categorie->libelle} ne peut PAS être parente de {$parentePotentielle->libelle}");
                        }
                    }
                }
            }

            // 4. Test spécifique si une catégorie ID est fournie
            if ($categorieId = $this->option('categorie-id')) {
                $this->info("\n4. Test spécifique pour la catégorie ID {$categorieId} :");
                $categorie = CategorieMP::find($categorieId);

                if ($categorie) {
                    $this->line("   Catégorie : {$categorie->libelle}");
                    $this->line("   Parente actuelle : " . ($categorie->categorieParente ? $categorie->categorieParente->libelle : 'Aucune'));

                    $this->line("\n   Test avec chaque catégorie comme parente potentielle :");
                    foreach ($categories as $parentePotentielle) {
                        if ($categorie->id !== $parentePotentielle->id) {
                            $peutEtre = $this->peutEtreParente($categorie, $parentePotentielle->id);
                            $status = $peutEtre ? "✅" : "❌";
                            $this->line("     {$status} {$parentePotentielle->libelle} (ID: {$parentePotentielle->id})");
                        }
                    }
                } else {
                    $this->error("   Catégorie ID {$categorieId} non trouvée");
                }
            }

            $this->info("\n✅ Diagnostic terminé !");
        } catch (\Exception $e) {
            $this->error("❌ Erreur lors du diagnostic : " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Fonction pour obtenir tous les descendants d'une catégorie
     */
    private function getDescendants(CategorieMP $categorie): array
    {
        $descendants = [];
        $sousCategories = $categorie->sousCategories;

        foreach ($sousCategories as $sousCategorie) {
            $descendants[] = $sousCategorie->id;
            $descendants = array_merge($descendants, $this->getDescendants($sousCategorie));
        }

        return $descendants;
    }

    /**
     * Fonction pour vérifier si une catégorie peut être parente
     */
    private function peutEtreParente(CategorieMP $categorie, $parentId): bool
    {
        if ($categorie->id == $parentId) {
            return false; // Une catégorie ne peut pas être sa propre parente
        }

        // Vérifier récursivement dans la hiérarchie
        $parent = CategorieMP::find($parentId);
        if (!$parent) {
            return true;
        }

        // Vérifier si la catégorie actuelle est dans les descendants du parent potentiel
        $descendants = $this->getDescendants($parent);
        return !in_array($categorie->id, $descendants);
    }
}
