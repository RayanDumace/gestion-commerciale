<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TauxTva;

class TauxTvaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tauxTvas = [
            [
                'code' => 'TVA-STD01',
                'libelle' => 'TVA Standard',
                'description' => 'Taux de TVA standard applicable à la plupart des biens et services',
                'taux_tva' => 19.6,
                'type_tva' => 'standard',
                'actif' => true,
                'compte_comptable' => '4457',
                'notes' => 'Taux standard en vigueur'
            ],
            [
                'code' => 'TVA-RED01',
                'libelle' => 'TVA Réduit',
                'description' => 'Taux de TVA réduit pour certains biens et services spécifiques',
                'taux_tva' => 10.0,
                'type_tva' => 'reduit',
                'actif' => true,
                'compte_comptable' => '4457',
                'notes' => 'Taux réduit pour les produits de première nécessité'
            ],
            [
                'code' => 'TVA-SUP01',
                'libelle' => 'TVA Super Réduit',
                'description' => 'Taux de TVA super réduit pour les produits essentiels',
                'taux_tva' => 5.5,
                'type_tva' => 'super_reduit',
                'actif' => true,
                'compte_comptable' => '4457',
                'notes' => 'Taux super réduit pour les produits alimentaires de base'
            ],
            [
                'code' => 'TVA-ZER01',
                'libelle' => 'TVA Zéro',
                'description' => 'Taux de TVA à 0% pour les exportations et certains services',
                'taux_tva' => 0.0,
                'type_tva' => 'zero',
                'actif' => true,
                'compte_comptable' => '4457',
                'notes' => 'Taux zéro pour les exportations'
            ],
            [
                'code' => 'TVA-EXO01',
                'libelle' => 'TVA Exonéré',
                'description' => 'Produits et services exonérés de TVA',
                'taux_tva' => 0.0,
                'type_tva' => 'exonere',
                'actif' => true,
                'compte_comptable' => '4457',
                'notes' => 'Exonération de TVA pour certains services'
            ]
        ];

        foreach ($tauxTvas as $tauxTva) {
            TauxTva::updateOrCreate(
                ['code' => $tauxTva['code']],
                $tauxTva
            );
        }
    }
}
