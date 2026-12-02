<?php

namespace Database\Factories;

use App\Models\EtapeProjet;
use App\Models\Projet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EtapeProjet>
 */
class EtapeProjetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'projet_id' => Projet::factory(),
            'code' => fake()->unique()->numerify('PRJ-####-####-E##'),
            'libelle' => fake()->sentence(2),
            'description' => fake()->optional()->sentence(),
            'ordre' => fake()->numberBetween(1, 20),
            'statut' => EtapeProjet::STATUT_A_FAIRE,
        ];
    }
}
