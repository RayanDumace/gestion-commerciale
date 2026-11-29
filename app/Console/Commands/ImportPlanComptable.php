<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportPlanComptable extends Command
{
    protected $signature = 'plan-comptable:import {file} {--plan=SYSCOHADA} {--code=SYSCOHADA} {--pays=Afrique} {--ver=2022}';

    protected $description = 'Importer un plan comptable depuis un fichier Excel';

    public function handle()
    {
        $file = $this->argument('file');
        $planName = $this->option('plan');
        $code = $this->option('code');
        $pays = $this->option('pays');
        $version = $this->option('ver');

        if (! file_exists($file)) {
            $this->error("Le fichier $file n'existe pas !");

            return 1;
        }

        $this->info("Import du plan comptable $planName depuis $file...");

        try {
            // Créer ou récupérer le plan comptable
            $planId = $this->creerPlanComptable($planName, $code, $pays, $version);

            // Charger le fichier Excel
            $spreadsheet = IOFactory::load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            // Ignorer l'en-tête
            array_shift($rows);

            $bar = $this->output->createProgressBar(count($rows));
            $bar->start();

            $comptesImports = 0;
            $erreurs = [];

            foreach ($rows as $index => $row) {
                try {
                    $numero = trim($row[0] ?? '');
                    $libelle = trim($row[1] ?? '');

                    if (empty($numero) || empty($libelle)) {
                        continue;
                    }

                    // Vérifier si le compte existe déjà
                    $existe = DB::table('comptes_standards')
                        ->where('plan_standard_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('plans_comptables_standards', $planId))
                        ->where('numero', $numero)
                        ->exists();

                    if (! $existe) {
                        $compteStandard = [
                            'plan_standard_id' => $planId,
                            'plan_standard_uuid' => \App\Services\UuidForeignKeyResolver::keyValue('plans_comptables_standards', $planId),
                            'numero' => $numero,
                            'libelle' => $libelle,
                            'type' => $this->determinerType($numero),
                            'niveau' => $this->calculerNiveau($numero),
                            'parent_numero' => $this->trouverParent($numero),
                            'collectif' => $this->estCollectif($numero),
                            'obligatoire' => $this->estObligatoire($numero),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        DB::table('comptes_standards')->insert(
                            \App\Services\UuidForeignKeyResolver::pivotAttributes('comptes_standards', $compteStandard),
                        );
                        $comptesImports++;
                    }
                } catch (\Exception $e) {
                    $erreurs[] = 'Ligne '.($index + 2).': '.$e->getMessage();
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine();

            $this->info('Import terminé !');
            $this->info("Comptes importés : $comptesImports");

            if (! empty($erreurs)) {
                $this->warn('Erreurs rencontrées :');
                foreach ($erreurs as $erreur) {
                    $this->line("- $erreur");
                }
            }

            return 0;
        } catch (\Exception $e) {
            $this->error("Erreur lors de l'import : ".$e->getMessage());

            return 1;
        }
    }

    private function creerPlanComptable($nom, $code, $pays, $version)
    {
        $plan = DB::table('plans_comptables_standards')
            ->where('code', $code)
            ->first();

        if ($plan) {
            return $plan->id;
        }

        return DB::table('plans_comptables_standards')->insertGetId([
            'code' => $code,
            'nom' => $nom,
            'pays' => $pays,
            'version' => $version,
            'description' => "Plan comptable $nom importé automatiquement",
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function determinerType($numero)
    {
        $premierChiffre = substr($numero, 0, 1);

        switch ($premierChiffre) {
            case '1':
            case '2':
            case '3':
                return 'actif';
            case '4':
                return 'passif';
            case '5':
                return 'tresorerie';
            case '6':
                return 'charge';
            case '7':
                return 'produit';
            default:
                return 'charge';
        }
    }

    private function calculerNiveau($numero)
    {
        $longueur = strlen($numero);

        if ($longueur <= 2) {
            return 1;
        }
        if ($longueur <= 3) {
            return 2;
        }
        if ($longueur <= 4) {
            return 3;
        }
        if ($longueur <= 5) {
            return 4;
        }

        return 5;
    }

    private function trouverParent($numero)
    {
        $longueur = strlen($numero);

        if ($longueur <= 2) {
            return null;
        }

        return substr($numero, 0, $longueur - 1);
    }

    private function estCollectif($numero)
    {
        return substr($numero, -1) === '0';
    }

    private function estObligatoire($numero)
    {
        $comptesObligatoires = ['1', '2', '3', '4', '5', '6', '7'];

        return in_array(substr($numero, 0, 1), $comptesObligatoires);
    }
}
