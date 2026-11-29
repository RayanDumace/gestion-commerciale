<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Marchandise;
use App\Services\ArticleSyncService;
use Illuminate\Console\Command;

class TestSyncMarchandiseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:sync-marchandise';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test de synchronisation des marchandises vers les articles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Test de synchronisation des marchandises...');

        try {
            // 1. Récupérer une marchandise existante
            $marchandise = Marchandise::with('categorie')->first();

            if (! $marchandise) {
                $this->error('❌ Aucune marchandise trouvée dans la base de données');

                return 1;
            }

            $this->info("📦 Marchandise trouvée : {$marchandise->libelle} (ID: {$marchandise->id})");
            $this->info("   Catégorie : {$marchandise->categorie->libelle} (ID: {$marchandise->categorie->id})");

            // 2. Tester la synchronisation
            $this->info('🔄 Test de synchronisation...');
            $syncService = new ArticleSyncService;
            $article = $syncService->syncMarchandise($marchandise);

            $this->info('✅ Synchronisation réussie !');
            $this->info("   Article créé/mis à jour : {$article->nom} (ID: {$article->id})");
            $this->info("   Catégorie article : {$article->categorie->libelle} (ID: {$article->categorie->id})");
            $this->info("   Source sync : {$article->source_sync}");
            $this->info("   Marchandise ID : {$article->marchandise_id}");

            // 3. Vérifier que l'article existe bien
            $articleVerifie = Article::where('marchandise_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('marchandises', $marchandise->id))->first();
            if ($articleVerifie) {
                $this->info('✅ Vérification réussie : l\'article existe en base');
            } else {
                $this->error('❌ Erreur : l\'article n\'existe pas en base');

                return 1;
            }

            $this->info('🎉 Test terminé avec succès !');

            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Erreur lors du test : '.$e->getMessage());
            $this->error('Trace : '.$e->getTraceAsString());

            return 1;
        }
    }
}
