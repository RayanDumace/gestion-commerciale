<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetTransactionalData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:reset-transactions 
                            {--force : Force l\'exécution sans confirmation}
                            {--backup : Créer une sauvegarde avant le vidage}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Vider toutes les tables transactionnelles (factures, bons, paiements, etc.) tout en préservant la configuration';

    /**
     * Tables à vider dans l'ordre (pour respecter les contraintes FK)
     */
    private $tablesToEmpty = [
        // Logs et système
        'activity_logs',
        'cache',
        'cache_locks',
        'sessions',
        'jobs',
        'job_batches',
        'failed_jobs',
        
        // Comptabilité
        'lignes_ecritures',
        'ecritures_comptables',
        'ecriture_comptable_productions',
        
        // Trésorerie
        'mouvements_caisse',
        'operations_bancaires',
        
        // Paiements et créances
        'alertes_creances',
        'suivi_creances',
        'paiements',
        
        // Avoirs
        'lignes_avoirs',
        'avoirs',
        
        // Livraisons
        'lignes_livraison',
        'livraisons',
        'conversions_bordereau_factures',
        'lignes_bordereau_livraison',
        'bordereaux_livraison',
        
        // Factures
        'ligne_facture_vente_directs',
        'facture_vente_directs',
        'ligne_factures',
        'factures',
        
        // Bons de commande et proformas
        'ligne_bons_commande',
        'bons_commande',
        'ligne_proformas',
        'proformas',
        
        // Mouvements de stock
        'lignes_sorties_stock',
        'sorties_stock',
        'sorties_stock_mp',
        'lignes_entree_stock',
        'entrees_stock',
        'mouvements_stock',
        'series_lots',
        
        // Production
        'composants_production',
        'composants_ordre_production',
        'productions',
        'lignes_ordre_production',
        'ordres_production',
        'ligne_ordre_production_m_p_s',
        'matieres_premieres_produites',
        'ordre_production_m_p_s',
        'ligne_ordre_production_marchandises',
        'marchandises_produites',
        'ordre_production_marchandises',
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('═══════════════════════════════════════════════════════════');
        $this->info('  VIDAGE DES TABLES TRANSACTIONNELLES');
        $this->info('═══════════════════════════════════════════════════════════');
        $this->newLine();

        // Vérification de sécurité
        if (!$this->option('force')) {
            $this->warn('⚠️  ATTENTION : Cette opération est IRRÉVERSIBLE !');
            $this->warn('⚠️  Toutes les factures, bons, paiements, etc. seront supprimés.');
            $this->newLine();
            
            if (!$this->confirm('Êtes-vous ABSOLUMENT SÛR de vouloir continuer ?', false)) {
                $this->error('❌ Opération annulée par l\'utilisateur.');
                return Command::FAILURE;
            }
            
            // Double confirmation
            if (!$this->confirm('Dernière confirmation : Voulez-vous vraiment vider TOUTES les données transactionnelles ?', false)) {
                $this->error('❌ Opération annulée par l\'utilisateur.');
                return Command::FAILURE;
            }
        }

        // Créer une sauvegarde si demandé
        if ($this->option('backup')) {
            $this->info('💾 Création d\'une sauvegarde...');
            $this->call('backup:run', ['--only-db' => true]);
        }

        $this->newLine();
        $this->info('🚀 Démarrage du vidage...');
        $this->newLine();

        DB::beginTransaction();

        try {
            // Désactiver les contraintes FK temporairement
            DB::statement('PRAGMA foreign_keys = OFF');

            // Vidage des tables
            $progressBar = $this->output->createProgressBar(count($this->tablesToEmpty));
            $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
            $progressBar->setMessage('Démarrage...');

            foreach ($this->tablesToEmpty as $table) {
                if (Schema::hasTable($table)) {
                    $progressBar->setMessage("Vidage de: $table");
                    DB::table($table)->delete();
                    $progressBar->advance();
                } else {
                    $progressBar->advance();
                }
            }

            // Vider les tables avec problèmes de FK séparément
            $problematicTables = [
                'mouvements_stock_production',
                'chiffres_affaires'
            ];
            
            foreach ($problematicTables as $table) {
                if (Schema::hasTable($table)) {
                    try {
                        DB::statement("DELETE FROM $table");
                    } catch (\Exception $e) {
                        // Ignorer si erreur FK vers tables inexistantes
                    }
                }
            }

            $progressBar->setMessage('Terminé !');
            $progressBar->finish();
            $this->newLine(2);

            // Réinitialisation des soldes
            $this->info('💰 Réinitialisation des soldes...');
            $this->resetBalances();

            // Réinitialisation des compteurs auto-increment
            $this->info('🔢 Réinitialisation des compteurs...');
            $this->resetAutoIncrements();

            // Réactiver les contraintes FK
            DB::statement('PRAGMA foreign_keys = ON');

            // Vérifier l'intégrité
            $this->info('🔍 Vérification de l\'intégrité de la base...');
            $integrity = DB::select('PRAGMA integrity_check');
            
            if ($integrity[0]->integrity_check !== 'ok') {
                throw new \Exception('Problème d\'intégrité détecté !');
            }

            DB::commit();

            $this->newLine();
            $this->info('═══════════════════════════════════════════════════════════');
            $this->info('✅ VIDAGE TERMINÉ AVEC SUCCÈS !');
            $this->info('═══════════════════════════════════════════════════════════');
            $this->newLine();
            
            $this->displaySummary();

            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            DB::statement('PRAGMA foreign_keys = ON');
            
            $this->newLine();
            $this->error('❌ ERREUR : ' . $e->getMessage());
            $this->error('La transaction a été annulée. Aucune donnée n\'a été supprimée.');
            
            return Command::FAILURE;
        }
    }

    /**
     * Réinitialiser les soldes et stocks
     */
    private function resetBalances()
    {
        // Clients
        if (Schema::hasTable('clients')) {
            DB::table('clients')->update([
                'solde' => 0,
                'credit' => 0
            ]);
        }

        // Articles
        if (Schema::hasTable('articles')) {
            DB::table('articles')->update(['stock_actuel' => 0]);
        }

        // Stocks par agence
        if (Schema::hasTable('stocks_par_agence')) {
            DB::table('stocks_par_agence')->update(['stock_actuel' => 0]);
        }

        // Stock production
        if (Schema::hasTable('stock_production')) {
            DB::table('stock_production')->update([
                'quantite_disponible' => 0,
                'quantite_reservee' => 0,
                'quantite_en_transit' => 0,
                'quantite_totale' => 0,
                'valeur_stock' => 0
            ]);
        }

        // Matières premières
        if (Schema::hasTable('matieres_premieres')) {
            DB::table('matieres_premieres')->update([
                'stock_actuel' => 0,
                'valeur_stock' => 0
            ]);
        }

        // Marchandises
        if (Schema::hasTable('marchandises')) {
            DB::table('marchandises')->update([
                'stock_actuel' => 0,
                'valeur_stock' => 0
            ]);
        }

        // Commerciaux
        if (Schema::hasTable('commerciaux')) {
            DB::table('commerciaux')->update(['chiffre_affaires_actuel' => 0]);
        }

        // Vendeurs
        if (Schema::hasTable('vendeurs')) {
            DB::table('vendeurs')->update(['chiffre_affaires_actuel' => 0]);
        }
    }

    /**
     * Réinitialiser les compteurs auto-increment
     */
    private function resetAutoIncrements()
    {
        $tables = [
            'facture_vente_directs', 'ligne_facture_vente_directs',
            'factures', 'ligne_factures',
            'bons_commande', 'ligne_bons_commande',
            'proformas', 'ligne_proformas',
            'bordereaux_livraison', 'lignes_bordereau_livraison',
            'livraisons', 'lignes_livraison',
            'avoirs', 'lignes_avoirs',
            'paiements', 'entrees_stock', 'lignes_entree_stock',
            'sorties_stock', 'lignes_sorties_stock', 'sorties_stock_mp',
            'mouvements_stock', 'mouvements_stock_production',
            'ordres_production', 'lignes_ordre_production',
            'productions', 'composants_production', 'composants_ordre_production',
            'ecritures_comptables', 'ecriture_comptable_productions',
            'mouvements_caisse', 'operations_bancaires',
            'activity_logs', 'chiffres_affaires',
            'ordre_production_m_p_s', 'ligne_ordre_production_m_p_s',
            'ordre_production_marchandises', 'ligne_ordre_production_marchandises',
            'matieres_premieres_produites', 'marchandises_produites',
            'conversions_bordereau_factures', 'series_lots',
            'lignes_ecritures', 'suivi_creances', 'alertes_creances'
        ];

        foreach ($tables as $table) {
            DB::delete("DELETE FROM sqlite_sequence WHERE name = ?", [$table]);
        }
    }

    /**
     * Afficher le résumé
     */
    private function displaySummary()
    {
        $this->table(
            ['Catégorie', 'Statut'],
            [
                ['Transactions', '✅ Supprimées'],
                ['Configuration', '✅ Préservée'],
                ['Soldes', '✅ Réinitialisés à zéro'],
                ['Compteurs', '✅ Réinitialisés'],
                ['Intégrité DB', '✅ Vérifiée'],
            ]
        );

        $this->newLine();
        $this->info('📊 Données préservées :');
        $this->line('   • Utilisateurs et permissions');
        $this->line('   • Clients et fournisseurs');
        $this->line('   • Articles et catégories');
        $this->line('   • Agences et entrepôts');
        $this->line('   • Vendeurs et commerciaux');
        $this->line('   • Modes de paiement et taux');
        $this->line('   • Paramètres société');
        
        $this->newLine();
        $this->info('✨ Vous pouvez maintenant saisir de nouvelles factures et bons !');
        $this->newLine();
    }
}

