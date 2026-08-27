<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CompteComptableTresorerie;

class CompteComptableTresorerieSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $comptesDefaut = [
            [
                'code_comptable' => '512000',
                'libelle_comptable' => 'Banques',
                'type_tresorerie' => 'banque',
                'classe_comptable' => '512',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les banques',
                'actif' => true,
                'ordre_affichage' => 1
            ],
            [
                'code_comptable' => '530000',
                'libelle_comptable' => 'Caisse',
                'type_tresorerie' => 'caisse',
                'classe_comptable' => '53',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour la caisse',
                'actif' => true,
                'ordre_affichage' => 2
            ],
            [
                'code_comptable' => '540000',
                'libelle_comptable' => 'Chèques et valeurs à encaisser',
                'type_tresorerie' => 'cheque',
                'classe_comptable' => '54',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les chèques',
                'actif' => true,
                'ordre_affichage' => 3
            ],
            [
                'code_comptable' => '580000',
                'libelle_comptable' => 'Virements internes',
                'type_tresorerie' => 'virement',
                'classe_comptable' => '58',
                'devise' => 'FCFA',
                'description' => 'Compte comptable par défaut pour les virements internes',
                'actif' => true,
                'ordre_affichage' => 4
            ],
            [
                'code_comptable' => '590000',
                'libelle_comptable' => 'Autres comptes de trésorerie',
                'type_tresorerie' => 'autre',
                'classe_comptable' => '59',
                'devise' => 'FCFA',
                'description' => 'Compte comptable pour autres types de trésorerie',
                'actif' => true,
                'ordre_affichage' => 5
            ]
        ];

        foreach ($comptesDefaut as $compteData) {
            CompteComptableTresorerie::updateOrCreate(
                ['code_comptable' => $compteData['code_comptable']],
                $compteData
            );
        }

        $this->command->info('Comptes comptables de trésorerie SYSCOHADA initialisés avec succès !');
    }
}
