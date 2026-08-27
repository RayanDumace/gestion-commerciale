<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\ChiffresAffaire;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ChiffresAffaires extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $clients = Client::factory()->count(10)->create();
        $commerciaux = Commercial::factory()->count(5)->create();
        $articles = Article::factory()->count(10)->create();
        $modes = ['Espèces', 'Chèque', 'Mobile Money', 'Virement'];
        $vendeurs = Commercial::factory()->count(5)->create();

        for ($i = 0; $i < 100; $i++) {
            ChiffresAffaire::create([
                'date' => Carbon::now()->subDays(rand(0, 60)),
                'client_id' => $clients->random()->id,
                'commercial_id' => $commerciaux->random()->id,
                'vendeur_id' => $vendeurs->random()->id,
                'facturier_id' => 'Facturier_' . rand(1, 5),
                'mode_paiement' => $modes[array_rand($modes)],
                'article_id' => $articles->random()->id,
                'montant' => rand(10000, 100000),
            ]);
        }
    }
}