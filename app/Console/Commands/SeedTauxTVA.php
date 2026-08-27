<?php

namespace App\Console\Commands;

use App\Models\TauxTva;
use Illuminate\Console\Command;

class SeedTauxTVA extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seed:taux-tva {--force : Forcer la mise à jour des taux existants}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ajouter les taux de TVA par défaut (0%, 19.25%, 20%, 10%, 5.5%)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Début de l\'ajout des taux de TVA...');

        // Données des taux de TVA à ajouter
        $tauxTVAData = [
            [
                'code' => 'TVA000',
                'libelle' => 'TVA Zéro 0%',
                'description' => 'Taux de TVA à 0% - Produits exonérés',
                'taux_tva' => 0.00,
                'type_tva' => 'zero',
                'actif' => true,
                'date_debut' => '2024-01-01',
                'compte_comptable' => '4457',
                'notes' => 'TVA à 0% pour produits exonérés',
                'created_by' => 1,
                'updated_by' => 1
            ],
            [
                'code' => 'TVA1925',
                'libelle' => 'TVA Standard 19.25%',
                'description' => 'Taux de TVA standard à 19.25%',
                'taux_tva' => 19.25,
                'type_tva' => 'standard',
                'actif' => true,
                'date_debut' => '2024-01-01',
                'compte_comptable' => '4457',
                'notes' => 'TVA standard 19.25%',
                'created_by' => 1,
                'updated_by' => 1
            ],
            [
                'code' => 'TVA200',
                'libelle' => 'TVA Standard 20%',
                'description' => 'Taux de TVA standard à 20%',
                'taux_tva' => 20.00,
                'type_tva' => 'standard',
                'actif' => true,
                'date_debut' => '2024-01-01',
                'compte_comptable' => '4457',
                'notes' => 'TVA standard 20%',
                'created_by' => 1,
                'updated_by' => 1
            ],
            [
                'code' => 'TVA100',
                'libelle' => 'TVA Réduit 10%',
                'description' => 'Taux de TVA réduit à 10%',
                'taux_tva' => 10.00,
                'type_tva' => 'reduit',
                'actif' => true,
                'date_debut' => '2024-01-01',
                'compte_comptable' => '4457',
                'notes' => 'TVA réduit 10%',
                'created_by' => 1,
                'updated_by' => 1
            ],
            [
                'code' => 'TVA550',
                'libelle' => 'TVA Super Réduit 5.5%',
                'description' => 'Taux de TVA super réduit à 5.5%',
                'taux_tva' => 5.50,
                'type_tva' => 'super_reduit',
                'actif' => true,
                'date_debut' => '2024-01-01',
                'compte_comptable' => '4457',
                'notes' => 'TVA super réduit 5.5%',
                'created_by' => 1,
                'updated_by' => 1
            ]
        ];

        $successCount = 0;
        $errorCount = 0;
        $updatedCount = 0;

        $progressBar = $this->output->createProgressBar(count($tauxTVAData));
        $progressBar->start();

        foreach ($tauxTVAData as $data) {
            try {
                // Vérifier si le taux existe déjà
                $existingTaux = TauxTva::where('code', $data['code'])->first();

                if ($existingTaux) {
                    if ($this->option('force')) {
                        $existingTaux->update($data);
                        $updatedCount++;
                        $this->line("\n⚠️  Taux {$data['code']} mis à jour");
                    } else {
                        $this->line("\n⏭️  Taux {$data['code']} existe déjà (utilisez --force pour mettre à jour)");
                    }
                } else {
                    // Créer le nouveau taux
                    TauxTva::create($data);
                    $successCount++;
                    $this->line("\n✅ Taux {$data['code']} ({$data['libelle']}) créé");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("\n❌ Erreur lors de la création du taux {$data['code']}: " . $e->getMessage());
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Résumé
        $this->info('📊 Résumé de l\'opération :');
        $this->line("✅ Taux créés avec succès : {$successCount}");
        $this->line("🔄 Taux mis à jour : {$updatedCount}");
        $this->line("❌ Erreurs rencontrées : {$errorCount}");

        // Afficher tous les taux existants
        $this->newLine();
        $this->info('📋 Liste des taux de TVA existants :');

        $allTaux = TauxTva::orderBy('taux_tva')->get();

        if ($allTaux->count() > 0) {
            $table = $this->table(
                ['Code', 'Libellé', 'Taux', 'Type', 'Statut'],
                $allTaux->map(function ($taux) {
                    $status = $taux->actif ? '🟢 Actif' : '🔴 Inactif';
                    return [
                        $taux->code,
                        $taux->libelle,
                        $taux->taux_tva . '%',
                        $taux->type_tva,
                        $status
                    ];
                })->toArray()
            );

            $table->render();
        } else {
            $this->warn('Aucun taux de TVA trouvé dans la base de données.');
        }

        $this->info('🎉 Script terminé !');

        return 0;
    }
}
