<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ArticleSyncService;
use App\Models\MatierePremiere;
use App\Models\Marchandise;
use App\Models\Article;

class SyncArticlesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:sync {--type=all : Type de synchronisation (mp, marchandise, all)} {--cleanup : Nettoyer les articles orphelins}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronise les matières premières et marchandises vers la table articles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        $cleanup = $this->option('cleanup');

        $this->info('🔄 Début de la synchronisation des articles...');
        $this->newLine();

        $syncService = new ArticleSyncService();

        try {
            // Nettoyage des articles orphelins si demandé
            if ($cleanup) {
                $this->info('🧹 Nettoyage des articles orphelins...');
                $deletedCount = $syncService->cleanupOrphanedArticles();
                $this->info("✅ {$deletedCount} articles orphelins supprimés");
                $this->newLine();
            }

            // Synchronisation des matières premières
            if ($type === 'all' || $type === 'mp') {
                $this->info('🏭 Synchronisation des matières premières...');
                $mpCount = MatierePremiere::count();
                $this->info("📊 {$mpCount} matières premières trouvées");

                $bar = $this->output->createProgressBar($mpCount);
                $bar->start();

                $syncedMP = $syncService->syncAllMatieresPremieres();
                $bar->finish();

                $this->newLine();
                $this->info("✅ {$syncedMP} matières premières synchronisées");
                $this->newLine();
            }

            // Synchronisation des marchandises
            if ($type === 'all' || $type === 'marchandise') {
                $this->info('🛍️ Synchronisation des marchandises...');
                $marchandiseCount = Marchandise::count();
                $this->info("📊 {$marchandiseCount} marchandises trouvées");

                $bar = $this->output->createProgressBar($marchandiseCount);
                $bar->start();

                $syncedMarchandises = $syncService->syncAllMarchandises();
                $bar->finish();

                $this->newLine();
                $this->info("✅ {$syncedMarchandises} marchandises synchronisées");
                $this->newLine();
            }

            // Statistiques finales
            $this->info('📈 Statistiques finales :');
            $this->newLine();

            $totalMP = MatierePremiere::count();
            $totalMarchandises = Marchandise::count();
            $totalArticles = Article::count();
            $articlesMP = Article::where('type', 'matiere_premiere')->count();
            $articlesMarchandises = Article::where('type', 'marchandise')->count();
            $articlesSynchronises = Article::where('tags', 'like', '%synchronise%')->count();

            $this->table(
                ['Métrique', 'Valeur'],
                [
                    ['Matières premières', $totalMP],
                    ['Marchandises', $totalMarchandises],
                    ['Articles totaux', $totalArticles],
                    ['Articles MP', $articlesMP],
                    ['Articles marchandises', $articlesMarchandises],
                    ['Articles synchronisés', $articlesSynchronises],
                ]
            );

            $this->newLine();
            $this->info('🎉 Synchronisation terminée avec succès !');

            // Afficher quelques exemples d'articles synchronisés
            $this->newLine();
            $this->info('📋 Exemples d\'articles synchronisés :');

            $exemples = Article::where('tags', 'like', '%synchronise%')
                ->with(['categorie'])
                ->limit(5)
                ->get();

            if ($exemples->count() > 0) {
                $this->table(
                    ['Code', 'Nom', 'Type', 'Catégorie', 'Source'],
                    $exemples->map(function ($article) {
                        $source = 'Inconnue';
                        if (strpos($article->notes_internes, 'matiere_premiere') !== false) {
                            $source = 'MP';
                        } elseif (strpos($article->notes_internes, 'marchandise') !== false) {
                            $source = 'Marchandise';
                        }

                        return [
                            $article->code,
                            $article->nom,
                            $article->type,
                            $article->categorie ? $article->categorie->libelle : 'N/A',
                            $source
                        ];
                    })->toArray()
                );
            } else {
                $this->warn('Aucun article synchronisé trouvé');
            }
        } catch (\Exception $e) {
            $this->error('❌ Erreur lors de la synchronisation : ' . $e->getMessage());
            $this->error('📋 Trace : ' . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
