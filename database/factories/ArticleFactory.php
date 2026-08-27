<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

use Illuminate\Support\Str;
/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(5)),
            'libelle' => $this->faker->company,
            'quantite' => $this->faker->numberBetween(1, 100),
            'prix' => $this->faker->numberBetween(1000, 100000),
            'unite' => $this->faker->randomElement(['kg', 'L', 'pièce', 'm²']), // ← AJOUTER une valeur valide ici
        ];
    }
}