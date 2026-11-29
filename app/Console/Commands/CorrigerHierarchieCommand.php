<?php

namespace App\Console\Commands;

use App\Models\CategorieMP;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CorrigerHierarchieCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'corriger:hierarchie {--force : Forcer la correction sans confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Corriger automatiquement les boucles hiérarchiques dans les catégories';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔧 Correction des boucles hiérarchiques...');

        try {
            // 1. Identifier les boucles
            $this->info("\n1. Identification des boucles hiérarchiques...");
            $boucles = $this->identifierBoucles();

            if (empty($boucles)) {
                $this->info('✅ Aucune boucle hiérarchique détectée !');

                return 0;
            }

            $this->warn('❌ '.count($boucles).' boucle(s) hiérarchique(s) détectée(s) :');
            foreach ($boucles as $boucle) {
                $this->line("   - {$boucle['categorie']->libelle} (ID: {$boucle['categorie']->id}) → {$boucle['parente']->libelle} (ID: {$boucle['parente']->id})");
            }

            // 2. Demander confirmation
            if (! $this->option('force')) {
                if (! $this->confirm('Voulez-vous corriger ces boucles en supprimant les relations problématiques ?')) {
                    $this->info("❌ Correction annulée par l'utilisateur");

                    return 0;
                }
            }

            // 3. Corriger les boucles
            $this->info("\n2. Correction des boucles...");
            $corrigees = 0;

            foreach ($boucles as $boucle) {
                try {
                    DB::beginTransaction();

                    $categorie = $boucle['categorie'];
                    $ancienneParente = $categorie->categorieParente ? $categorie->categorieParente->libelle : 'Aucune';

                    // Supprimer la relation problématique
                    $categorie->update(['categorie_parente_id' => null,
                        'categorie_parente_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('categories_mp', null), ]);

                    DB::commit();

                    $this->info("   ✅ {$categorie->libelle} : {$ancienneParente} → Aucune");
                    $corrigees++;
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("   ❌ Erreur lors de la correction de {$categorie->libelle} : ".$e->getMessage());
                }
            }

            $this->info("\n✅ Correction terminée ! {$corrigees} boucle(s) corrigée(s)");

            // 4. Vérification finale
            $this->info("\n3. Vérification finale...");
            $bouclesRestantes = $this->identifierBoucles();

            if (empty($bouclesRestantes)) {
                $this->info('✅ Aucune boucle hiérarchique restante !');
            } else {
                $this->warn("⚠️  {$bouclesRestantes} boucle(s) restante(s) - correction manuelle nécessaire");
            }
        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de la correction : '.$e->getMessage());

            return 1;
        }

        return 0;
    }

    /**
     * Identifier les boucles hiérarchiques
     */
    private function identifierBoucles(): array
    {
        $boucles = [];
        $categories = CategorieMP::with('categorieParente')->get();

        foreach ($categories as $categorie) {
            if ($categorie->categorie_parente_id) {
                // Vérifier si cette relation crée une boucle
                if (! $this->peutEtreParente($categorie, $categorie->categorie_parente_id)) {
                    $parente = CategorieMP::find($categorie->categorie_parente_id);
                    $boucles[] = [
                        'categorie' => $categorie,
                        'parente' => $parente,
                    ];
                }
            }
        }

        return $boucles;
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
        if (! $parent) {
            return true;
        }

        // Vérifier si la catégorie actuelle est dans les descendants du parent potentiel
        $descendants = $this->getDescendants($parent);

        return ! in_array($categorie->id, $descendants);
    }
}
