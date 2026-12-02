<?php

namespace Database\Factories;

use App\Models\EtapeProjet;
use App\Models\Projet;
use App\Models\TacheProjet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TacheProjet>
 */
class TacheProjetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'etape_id' => EtapeProjet::factory(),
            'projet_id' => Projet::factory(),
            'code' => fake()->unique()->numerify('PRJ-####-####-E##-T##'),
            'libelle' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'ordre' => fake()->numberBetween(1, 20),
            'priorite' => 'normale',
            'duree_estimee_minutes' => fake()->numberBetween(30, 600),
            'statut' => TacheProjet::STATUT_A_FAIRE,
        ];
    }
}
