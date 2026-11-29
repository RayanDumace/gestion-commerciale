<?php

namespace Database\Seeders;

use App\Models\CategorieArticle;
use App\Models\CategorieMarchandise;
use App\Models\Conditionnement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class FamillesBoissonsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Cette commande exige une connexion MySQL active. Aucune donnée n’a été ajoutée.');
        }

        DB::transaction(function (): void {
            $familles = [
                'B' => 'Brasseries',
                'U' => 'UCB',
                'G' => 'Guinness',
                'V' => 'Vin',
                'L' => 'Liqueurs',
                'BI' => 'Cannettes et boissons importées',
                'DI' => 'Divers',
                'E' => 'Eau',
            ];

            foreach ($familles as $code => $libelle) {
                $categorie = CategorieMarchandise::updateOrCreate(
                    ['code' => $code],
                    [
                        'libelle' => $libelle,
                        'description' => $libelle.' — famille de marchandises, conditionnement bouteille de 1.',
                        'unite_mesure' => 'BOUTEILLE',
                        'actif' => true,
                    ],
                );

                app(\App\Services\CategorieSyncService::class)
                    ->syncCategorieMarchandise($categorie);
            }

            $autresFamilles = [
                'TV' => 'TV',
                'LITS' => 'LITS',
                'MAT' => 'MATELAS',
                'VENTI' => 'VENTILATEURS',
                'DECOD' => 'DECODEURS',
                'FPRISE' => 'FICHE PRISE',
                'TBUR0' => 'TABLES BUREAU',
                'TSNAC' => 'TABLES SNACK',
                'CAMER' => 'CAMERA',
                'DVR' => 'DVR',
                'ORDI' => 'ORDINATEURS',
                'CLIM' => 'CLIMATISEURS',
                'IMPR' => 'IMPRIMANTE',
                'CHAISB' => 'CHAISES BUREAU',
                'CHAISS' => 'CHAISES SNACK',
                'CHAISC' => 'CHAISES CHAMBRES',
                'A2000W' => 'AMPLI 2000W',
                'A3000W' => 'AMPLI 3000W',
                'EQUAL' => 'EQUALISEUR',
                'MICRO' => 'MICRO',
                'CAISBA' => 'CAISSE BASSE',
                'SATEL' => 'SATELLITE',
                'FRIGO' => 'FRIGO',
                'CONGEL' => 'CONGELATEURS',
                'SERBI' => 'SERVICE BIERE',
                'OUVB' => 'OUVRE BIERE',
                'CASSI' => 'CASSIERS',
                'PLATS' => 'PLATS',
                'CUILL' => 'CUILLERE',
                'FOURC' => 'FOURCHETTES',
                'COUTE' => 'COUTEAU',
                'VERV' => 'VERRE A VIN',
                'VERE' => 'VERRE A EAU',
                'COMPS' => 'COMPTOIR SNACK',
                'COMPB' => 'COMPTOIR BAR',
                'LUST' => 'LUSTRE',
            ];

            foreach ($autresFamilles as $code => $libelle) {
                CategorieArticle::firstOrCreate(
                    ['code' => $code],
                    [
                        'libelle' => $libelle,
                        'type_element' => 'autre',
                        'conditionnement' => 'pièce',
                        'actif' => true,
                        'niveau_hierarchique' => 1,
                        'seuil_alerte' => 0,
                        'stock_maximum' => 0,
                        'duree_conservation' => 0,
                        'synchronisation_erp' => false,
                    ],
                );
            }

            $conditionnement = [
                'libelle' => 'Bouteille de 1',
                'description' => 'Conditionnement bouteille de 1, multiplicateur 1.',
                'actif' => true,
            ];

            $conditionnementIdentity = ['libelle' => 'Bouteille de 1'];

            if (Schema::hasColumn('conditionnements', 'conditionnement')) {
                $conditionnementIdentity = ['conditionnement' => 'Bouteille de 1'];
                $conditionnement['conditionnement'] = 'Bouteille de 1';
                $conditionnement['libelle'] = 'Bouteille de';
            }

            if (Schema::hasColumn('conditionnements', 'multiplicateur')) {
                $conditionnement['multiplicateur'] = 1;
            }

            Conditionnement::firstOrCreate($conditionnementIdentity, $conditionnement);
        });

        $this->command?->info('Les huit familles de marchandises et le conditionnement bouteille de 1 sont créés ou déjà présents sur MySQL.');
    }
}
