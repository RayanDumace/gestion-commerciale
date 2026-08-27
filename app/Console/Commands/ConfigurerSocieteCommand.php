<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ParametreSociete;

class ConfigurerSocieteCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'societe:configurer';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configurer les paramètres de base de la société';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Configuration des paramètres de la société');
        $this->newLine();

        // Vérifier si une société existe déjà
        $societe = ParametreSociete::first();
        if ($societe) {
            $this->warn('Une société est déjà configurée.');
            if (!$this->confirm('Voulez-vous la modifier ?')) {
                $this->info('Configuration annulée.');
                return;
            }
        }

        // Collecter les informations
        $nom = $this->ask('Nom complet de la société', $societe->nom ?? '');
        $nom_court = $this->ask('Nom court / Sigle', $societe->nom_court ?? '');
        $activite = $this->ask('Activité principale', $societe->activite ?? '');
        $num_contribuable = $this->ask('Numéro contribuable', $societe->num_contribuable ?? '');
        $tel_1 = $this->ask('Téléphone principal', $societe->tel_1 ?? '');
        $devise = $this->choice('Devise principale', ['XAF', 'EUR', 'USD', 'GBP'], $societe->devise ?? 'XAF');
        $tva = $this->ask('Taux de TVA (%)', $societe->tva ?? 19.25);

        // Informations optionnelles
        $description = $this->ask('Description (optionnel)', $societe->description ?? '');
        $adresse = $this->ask('Adresse (optionnel)', $societe->adresse ?? '');
        $tel_2 = $this->ask('Téléphone secondaire (optionnel)', $societe->tel_2 ?? '');
        $fax = $this->ask('Fax (optionnel)', $societe->fax ?? '');
        $bp = $this->ask('Boîte postale (optionnel)', $societe->bp ?? '');

        // Créer ou mettre à jour
        $data = [
            'nom' => $nom,
            'nom_court' => $nom_court,
            'activite' => $activite,
            'description' => $description,
            'num_contribuable' => $num_contribuable,
            'adresse' => $adresse,
            'tel_1' => $tel_1,
            'tel_2' => $tel_2,
            'fax' => $fax,
            'bp' => $bp,
            'devise' => $devise,
            'tva' => $tva,
        ];

        if ($societe) {
            $societe->update($data);
            $this->info('Société mise à jour avec succès !');
        } else {
            ParametreSociete::create($data);
            $this->info('Société créée avec succès !');
        }

        $this->newLine();
        $this->info('Récapitulatif :');
        $this->table(
            ['Champ', 'Valeur'],
            [
                ['Nom', $nom],
                ['Sigle', $nom_court],
                ['Activité', $activite],
                ['Contribuable', $num_contribuable],
                ['Téléphone', $tel_1],
                ['Devise', $devise],
                ['TVA', $tva . '%'],
            ]
        );
    }
}
