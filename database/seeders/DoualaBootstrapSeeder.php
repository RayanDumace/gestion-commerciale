<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\Ville;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DoualaBootstrapSeeder extends Seeder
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
            $ville = Ville::firstOrCreate(
                ['nom' => 'Douala', 'pays' => 'Cameroun'],
                [
                    'code' => 'DLA',
                    'zone_horaire' => 'Africa/Douala',
                    'monnaie' => 'FCFA',
                    'langues_officielles' => ['français', 'anglais'],
                    'actif' => true,
                ],
            );

            $agences = collect([
                'BAR' => ['libelle' => 'Bar', 'type_agence' => 'agence', 'tel_1' => '+237699000001'],
                'RECEPTION' => ['libelle' => 'Réception', 'type_agence' => 'agence', 'tel_1' => '+237699000002'],
                'DEPOT' => ['libelle' => 'Dépôt', 'type_agence' => 'depot_principale', 'tel_1' => '+237699000003'],
                'CAMBUS' => ['libelle' => 'CAMBUS', 'type_agence' => 'agence', 'tel_1' => '+237699000004'],
            ])->mapWithKeys(function (array $details, string $code) use ($ville): array {
                $agence = Agence::firstOrCreate(
                    ['identifiant' => 'DLA-'.$code],
                    [
                        'libelle' => $details['libelle'],
                        'ville' => $ville->nom,
                        'ville_id' => $ville->id,
                        'pays' => 'Cameroun',
                        'localisation' => 'Adresse fictive '.$details['libelle'].', Douala',
                        'depot' => 'Dépôt '.$details['libelle'],
                        'tel_1' => $details['tel_1'],
                        'responsable' => 'Responsable fictif '.$details['libelle'],
                        'type_agence' => $details['type_agence'],
                        'statut' => 'active',
                    ],
                );

                return [$code => $agence];
            });

            $caissiers = [];

            foreach ([
                'snack' => ['agence' => 'BAR', 'prenom' => 'Snack'],
                'reception' => ['agence' => 'RECEPTION', 'prenom' => 'Réception'],
            ] as $libelle => $details) {
                $agence = $agences->get($details['agence']);

                $caissier = Caissier::query()
                    ->where('agence_id', $agence->id)
                    ->where('nom', 'Caissier')
                    ->where('prenom', $details['prenom'])
                    ->first();

                if (! $caissier) {
                    $caissier = Caissier::withoutEvents(fn (): Caissier => Caissier::create([
                        'nom' => 'Caissier',
                        'prenom' => $details['prenom'],
                        'agence_id' => $agence->id,
                        'statut' => 'actif',
                        'role' => 'caissier',
                        'date_affectation' => now()->toDateString(),
                        'notes' => 'Identité fictive temporaire à remplacer.',
                    ]));
                }

                $caissiers[$libelle] = $caissier;
            }

            foreach ([
                'snack' => ['nom' => 'Caisse snack', 'agence' => 'BAR'],
                'reception' => ['nom' => 'Caisse reception', 'agence' => 'RECEPTION'],
            ] as $libelle => $details) {
                $agence = $agences->get($details['agence']);
                $caisse = Caisse::firstOrCreate(
                    ['agence_id' => $agence->id, 'nom_caisse' => $details['nom']],
                    [
                        'caissier_id' => $caissiers[$libelle]->id,
                        'statut' => 'active',
                        'type' => 'principale',
                        'description' => 'Caisse initialisée avec un caissier temporaire.',
                    ],
                );

                if ($caisse->caissier_id === null) {
                    $caisse->update(['caissier_id' => $caissiers[$libelle]->id]);
                }
            }
        });

        $this->command?->info('Données de Douala créées ou déjà présentes sur MySQL.');
    }
}
