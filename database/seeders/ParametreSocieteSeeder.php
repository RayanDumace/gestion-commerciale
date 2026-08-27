<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ParametreSociete;

class ParametreSocieteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si une société existe déjà
        if (ParametreSociete::count() === 0) {
            ParametreSociete::create([
                'nom' => 'Société Industrielle du Cameroun',
                'nom_court' => 'SIC',
                'activite' => 'Production et vente de produits alimentaires',
                'description' => 'Entreprise leader dans la production et la commercialisation de produits alimentaires de qualité au Cameroun.',
                'num_contribuable' => 'M123456789',
                'adresse' => '123 Avenue de l\'Indépendance, Yaoundé, Cameroun',
                'tel_1' => '+237 222 123 456',
                'tel_2' => '+237 222 123 457',
                'fax' => '+237 222 123 458',
                'bp' => 'BP 1234 Yaoundé',
                'devise' => 'XAF',
                'tva' => 19.25,
            ]);
        }
    }
}
