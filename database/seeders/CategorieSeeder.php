<?php

namespace Database\Seeders;

use App\Models\CategorieArticle;
use Illuminate\Database\Seeder;

use Illuminate\Support\Facades\DB; // <-- Ajoutez cette ligne

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        // Désactiver les contraintes FK
        DB::statement('PRAGMA foreign_keys = OFF;');

        // Vider la table
        DB::table('categorie_articles')->truncate();

        // Réinitialiser l’auto-incrément
        DB::statement('UPDATE sqlite_sequence SET seq = 0 WHERE name = "categorie_articles";');

        $parents = collect();

        // Créer 10 catégories principales
        for ($i = 1; $i <= 10; $i++) {
            $parent = CategorieArticle::create([
                'code' => 'CAT' . $i,
                'libelle' => 'Catégorie principale ' . $i,
                'description' => 'Description de la catégorie principale ' . $i,
                'conditionnement' => fake()->randomElement(['pièce', 'kg', 'litre', 'mètre', 'boite', 'autre']),
                'compte_comptable' => '37' . $i,
                'taux_tva' => fake()->optional()->randomFloat(2, 0, 19.25),
            ]);
            $parents->push($parent);
        }

        // Créer 30 sous-catégories
        for ($j = 11; $j <= 40; $j++) {
            CategorieArticle::create([
                'code' => 'CAT' . $j,
                'libelle' => 'Sous-catégorie ' . $j,
                'description' => 'Description de la sous-catégorie ' . $j,
                'categorie_parent_id' => $parents->random()->id,
                'conditionnement' => fake()->randomElement(['pièce', 'kg', 'litre', 'mètre', 'boîte', 'autre']),
                'compte_comptable' => '37' . rand(1000, 9999),
                'taux_tva' => fake()->optional()->randomFloat(2, 0, 19.25),
            ]);
        }

        // Réactiver les FK
        DB::statement('PRAGMA foreign_keys = ON;');
    }
}