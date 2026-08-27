<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ParametreComptableGesCom;

class ParametreComptableGesComSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Supprimer les paramètres existants
        ParametreComptableGesCom::truncate();

        // Créer les paramètres par défaut
        ParametreComptableGesCom::create([
            // Comptes par défaut
            'compte_ventes' => '7070',
            'compte_tva_collectee' => '4457',
            'compte_clients' => '411',
            'compte_remises' => '7090',
            'compte_banque' => '521',
            
            // Paramètres de validation
            'validation_automatique' => true,
            'controle_equilibre' => true,
            'controle_comptes' => true,
            'controle_dates' => true,
            
            // Paramètres de numérotation
            'prefixe_ecritures' => 'EC',
            'format_numero' => 'YYYY-NNNN',
            'prochain_numero' => 1,
            
            // Paramètres d'affichage
            'devise' => 'XAF',
            'format_montant' => 'standard',
            'ecritures_par_page' => 25,
            
            // Paramètres de sécurité
            'confirmation_suppression' => true,
            'log_modifications' => true,
            'backup_automatique' => false,
            'niveau_acces' => 'modification',
            
            // Paramètres d'export
            'format_export' => 'pdf',
            'export_avec_totaux' => true,
            'export_avec_filtres' => true,
            
            // Statut
            'actif' => true
        ]);

        $this->command->info('Paramètres comptables GesCom par défaut créés avec succès !');
    }
}
