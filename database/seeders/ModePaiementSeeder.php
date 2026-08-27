<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ModePaiement;

class ModePaiementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modesPaiement = [
            [
                'libelle' => 'Espèces',
                'description' => 'Paiement en espèces',
                'delai_echeance' => 0,
                'actif' => true,
                'securise' => false,
                'exige_reference' => false,
                'exige_justificatif' => false,
                'ordre_affichage' => 1,
                'couleur' => '#10B981',
                'icone' => '💵',
                'groupe' => 'physique',
                'valide_automatiquement' => true
            ],
            [
                'libelle' => 'Chèque',
                'description' => 'Paiement par chèque bancaire',
                'delai_echeance' => 3,
                'actif' => true,
                'securise' => true,
                'exige_reference' => true,
                'exige_justificatif' => true,
                'ordre_affichage' => 2,
                'couleur' => '#3B82F6',
                'icone' => '🏦',
                'groupe' => 'bancaire',
                'valide_automatiquement' => false
            ],
            [
                'libelle' => 'Virement bancaire',
                'description' => 'Paiement par virement bancaire',
                'delai_echeance' => 1,
                'actif' => true,
                'securise' => true,
                'exige_reference' => true,
                'exige_justificatif' => false,
                'ordre_affichage' => 3,
                'couleur' => '#8B5CF6',
                'icone' => '💳',
                'groupe' => 'bancaire',
                'valide_automatiquement' => true
            ],
            [
                'libelle' => 'Carte bancaire',
                'description' => 'Paiement par carte bancaire',
                'delai_echeance' => 0,
                'actif' => true,
                'securise' => true,
                'exige_reference' => true,
                'exige_justificatif' => false,
                'ordre_affichage' => 4,
                'couleur' => '#EF4444',
                'icone' => '💳',
                'groupe' => 'electronique',
                'valide_automatiquement' => true
            ],
            [
                'libelle' => 'Mobile Money',
                'description' => 'Paiement par mobile money (Orange Money, MTN Mobile Money, etc.)',
                'delai_echeance' => 0,
                'actif' => true,
                'securise' => true,
                'exige_reference' => true,
                'exige_justificatif' => false,
                'ordre_affichage' => 5,
                'couleur' => '#F59E0B',
                'icone' => '📱',
                'groupe' => 'mobile',
                'valide_automatiquement' => true
            ],
            [
                'libelle' => 'Traite',
                'description' => 'Paiement par traite bancaire',
                'delai_echeance' => 30,
                'actif' => true,
                'securise' => true,
                'exige_reference' => true,
                'exige_justificatif' => true,
                'ordre_affichage' => 6,
                'couleur' => '#6B7280',
                'icone' => '📄',
                'groupe' => 'bancaire',
                'valide_automatiquement' => false
            ]
        ];

        foreach ($modesPaiement as $mode) {
            ModePaiement::updateOrCreate(
                ['libelle' => $mode['libelle']],
                $mode
            );
        }
    }
}
