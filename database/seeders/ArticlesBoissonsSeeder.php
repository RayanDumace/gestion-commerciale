<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\CategorieArticle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ArticlesBoissonsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Cette commande exige une connexion MySQL active. Aucun article n’a été ajouté.');
        }

        $createdCount = 0;

        DB::transaction(function () use (&$createdCount): void {
            $this->call(FamillesBoissonsSeeder::class);

            $articlesParCategorie = [
                'B' => [
                    '33 export', 'Beaufort ordi', 'Beaufort leith', 'Booster cola', 'Castel beer', 'Castle', 'Chill',
                    'Dopel', 'Isenbeck', 'Manyan', 'Mutzig', 'Racine', 'Soder water', 'Tonic', 'Top orange',
                    'Top ananas', 'Top grenadine', 'Top pamplemousse', 'Coca cola', 'Fanta', 'Soda', 'Djino',
                ],
                'G' => ['GG', 'Harp', 'Malta G', 'Orijin', 'PG', 'Sminorf', 'Smooth G'],
                'U' => ['Kadji beer', 'K44', 'UCB'],
                'BI' => ['Hollandai', 'Heineken can', 'Heineken bouteil'],
                'DI' => ['Lotus', 'Kiss'],
                'E' => ['Tangui', 'Planet', 'Supermont', 'Vital', 'Opur'],
            ];

            foreach ($articlesParCategorie as $codeCategorie => $noms) {
                $categorie = CategorieArticle::query()
                    ->where('code', $codeCategorie)
                    ->firstOrFail();

                foreach ($noms as $nom) {
                    if (Article::query()
                        ->where('categorie_id', $categorie->id)
                        ->where('nom', $nom)
                        ->exists()) {
                        continue;
                    }

                    $reference = Str::upper(Str::ascii($nom));
                    $reference = substr((string) preg_replace('/[^A-Z0-9]/', '', $reference), 0, 4);
                    $codeBase = $codeCategorie.$reference;
                    $pattern = '/^'.preg_quote($codeBase, '/').'([0-9]+)$/';
                    $numerosExistants = Article::query()
                        ->where('code', 'like', $codeBase.'%')
                        ->pluck('code')
                        ->map(function (string $code) use ($pattern): ?int {
                            return preg_match($pattern, $code, $matches) === 1
                                ? (int) $matches[1]
                                : null;
                        })
                        ->filter()
                        ->all();

                    $numero = max($numerosExistants ?: [0]) + 1;
                    $code = $codeBase.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);

                    while (Article::query()->where('code', $code)->exists()) {
                        $numero++;
                        $code = $codeBase.str_pad((string) $numero, 4, '0', STR_PAD_LEFT);
                    }

                    Article::create([
                        'code' => $code,
                        'nom' => $nom,
                        'categorie_id' => $categorie->id,
                        'unite' => $categorie->conditionnement ?: 'pièce',
                        'conditionnement' => $categorie->conditionnement ?: 'pièce',
                        'type' => 'marchandise',
                        'actif' => true,
                    ]);

                    $createdCount++;
                }
            }
        });

        $this->command?->info("{$createdCount} article(s) ajouté(s). Les articles déjà présents ont été conservés.");
    }
}
