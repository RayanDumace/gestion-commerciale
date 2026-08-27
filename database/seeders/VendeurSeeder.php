<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vendeur;

class VendeurSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendeurs = [
            [
                'code' => 'V001',
                'nom' => 'Dupont',
                'prenom' => 'Jean',
                'telephone' => '+237 123456789',
                'email' => 'jean.dupont@example.com',
                'adresse' => 'Douala, Cameroun'
            ],
            [
                'code' => 'V002',
                'nom' => 'Martin',
                'prenom' => 'Marie',
                'telephone' => '+237 987654321',
                'email' => 'marie.martin@example.com',
                'adresse' => 'Yaoundé, Cameroun'
            ],
            [
                'code' => 'V003',
                'nom' => 'Bernard',
                'prenom' => 'Pierre',
                'telephone' => '+237 555666777',
                'email' => 'pierre.bernard@example.com',
                'adresse' => 'Bafoussam, Cameroun'
            ],
            [
                'code' => 'V004',
                'nom' => 'Petit',
                'prenom' => 'Sophie',
                'telephone' => '+237 111222333',
                'email' => 'sophie.petit@example.com',
                'adresse' => 'Bamenda, Cameroun'
            ],
            [
                'code' => 'V005',
                'nom' => 'Robert',
                'prenom' => 'Michel',
                'telephone' => '+237 444555666',
                'email' => 'michel.robert@example.com',
                'adresse' => 'Kribi, Cameroun'
            ]
        ];

        foreach ($vendeurs as $vendeur) {
            Vendeur::updateOrCreate(
                ['code' => $vendeur['code']],
                $vendeur
            );
        }
    }
}
