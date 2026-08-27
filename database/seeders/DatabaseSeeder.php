<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\ChiffresAffaires;
use Database\Seeders\ArticleSeeder;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeders essentiels pour le fonctionnement de l'application
        $this->call([
            // 1. Utilisateur admin par défaut (doit être créé en premier)
            UserSeeder::class,
            
            // 2. Paramètres de base
            ParametreSocieteSeeder::class,
            BillingFormatSeeder::class,
            ModePaiementSeeder::class,
            TauxTvaSeeder::class,
            CompteComptableTresorerieSeeder::class,
            TypeElementCompteSeeder::class,
            ParametreComptableGesComSeeder::class,
            
            // 3. Données métier (optionnelles mais recommandées)
            CategorieSeeder::class,
            ArticleSeeder::class,
            // ChiffresAffaires::class,
        ]);
    }
}
