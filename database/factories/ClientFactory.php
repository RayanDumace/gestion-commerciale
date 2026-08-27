<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

use Illuminate\Support\Str;

use App\Models\Client;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            //
            'code' => strtoupper(Str::random(5)),
            'nom' => $this->faker->company,
            'type' => $this->faker->randomElement(['societe', 'commercial', 'comptoire']), //  'societe', 'commercial', 'comptoire'
            'categorie' => $this->faker->randomElement(['taxable', 'exonere', 'export', 'autre']),
            'adresse' => $this->faker->randomElement(['akwa', 'Logpom', 'beedi', 'pk14']), // ou 'particulier', selon ce que tu veux
            'ville' => $this->faker->city(),
            'telephone' => '118218', // ou 'particulier', selon ce que tu veux

        ];
    }
}