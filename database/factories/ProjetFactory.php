<?php

namespace Database\Factories;

use App\Models\Projet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Projet>
 */
class ProjetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('PRJ-####-####'),
            'libelle' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'statut' => Projet::STATUT_BROUILLON,
            'date_debut_prevue' => fake()->optional()->date(),
            'date_fin_prevue' => fake()->optional()->date(),
        ];
    }
}
