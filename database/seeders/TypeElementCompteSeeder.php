<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TypeElementCompte;

class TypeElementCompteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $typesElements = [
            [
                'type_element' => 'matiere_premiere',
                'libelle' => 'Matières premières',
                'compte_defaut' => '601',
                'compte_libelle' => '601 - Matières premières',
                'actif' => true
            ],
            [
                'type_element' => 'marchandise',
                'libelle' => 'Marchandises',
                'compte_defaut' => '607',
                'compte_libelle' => '607 - Marchandises',
                'actif' => true
            ],
            [
                'type_element' => 'produit_fini',
                'libelle' => 'Produits finis',
                'compte_defaut' => '351',
                'compte_libelle' => '351 - Stocks de produits finis',
                'actif' => true
            ],
            [
                'type_element' => 'emballage',
                'libelle' => 'Emballages',
                'compte_defaut' => '602',
                'compte_libelle' => '602 - Autres approvisionnements',
                'actif' => true
            ],
            [
                'type_element' => 'autre',
                'libelle' => 'Autres',
                'compte_defaut' => '',
                'compte_libelle' => '',
                'actif' => true
            ]
        ];

        foreach ($typesElements as $type) {
            TypeElementCompte::updateOrCreate(
                ['type_element' => $type['type_element']],
                $type
            );
        }
    }
}
