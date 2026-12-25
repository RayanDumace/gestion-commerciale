<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        // 1. Ajouter la règle compte_precompte par défaut si elle n'existe pas
        if ($schema->hasTable('parametres_comptabilisation') && $schema->hasColumn('parametres_comptabilisation', 'cle')) {
            $existe = DB::table('parametres_comptabilisation')
                ->where('cle', 'compte_precompte')
                ->whereNull('societe_uuid')
                ->exists();

            if (! $existe) {
                DB::table('parametres_comptabilisation')->insert([
                    'uuid' => (string) Str::uuid(),
                    'societe_uuid' => null,
                    'cle' => 'compte_precompte',
                    'valeur' => '4458',
                    'type' => 'string',
                    'actif' => true,
                    'version' => 1,
                    'description' => 'Compte de précompte (SYSCOHADA révisé)',
                    'created_by_uuid' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Migrer la TVA par défaut de 18 % à 19,25 % dans parametres_comptables_mp
        if ($schema->hasTable('parametres_comptables_mp') && $schema->hasColumn('parametres_comptables_mp', 'taux_tva_defaut')) {
            $schema->table('parametres_comptables_mp', function (Blueprint $table): void {
                $table->decimal('taux_tva_defaut', 5, 2)->default(19.25)->change();
            });
        }

        // 3. Corriger compte_tva_collectee de 4457/445700 vers 4431 dans parametres_comptables_gescom
        if ($schema->hasTable('parametres_comptables_gescom')) {
            // Mise à jour de la règle par défaut si elle existe
            $regleExistante = DB::table('parametres_comptables_gescom')
                ->where('cle', 'compte_tva_collectee')
                ->where(function ($query) {
                    $query->where('valeur', '4457')
                        ->orWhere('valeur', '445700');
                })
                ->first();

            if ($regleExistante) {
                DB::table('parametres_comptables_gescom')
                    ->where('id', $regleExistante->id)
                    ->update(['valeur' => '4431']);
            }
        }

        // 4. Mettre à jour les taux TVA dans la table taux_tvas (s'assurer que 19,25 % est présent)
        if ($schema->hasTable('taux_tvas')) {
            $tvExistant = DB::table('taux_tvas')
                ->where('taux_tva', 19.25)
                ->where('actif', true)
                ->first();

            if (! $tvExistant) {
                DB::table('taux_tvas')->insert([
                    'code' => 'TVA-STD24',
                    'libelle' => 'TVA standard 19,25 %',
                    'taux_tva' => 19.25,
                    'type_tva' => 'standard',
                    'categorie_taxe' => 'tva',
                    'actif' => true,
                ]);
            }
        }

        // 5. S'assurer que le compte 4431 est bien le compte TVA collectée par défaut
        if ($schema->hasTable('parametres_comptabilisation')) {
            $regleTva = DB::table('parametres_comptabilisation')
                ->where('cle', 'compte_tva')
                ->where('actif', true)
                ->first();

            if ($regleTva && $regleTva->valeur !== '4431') {
                DB::table('parametres_comptabilisation')
                    ->where('id', $regleTva->id)
                    ->update(['valeur' => '4431']);
            }
        }
    }

    public function down(): void
    {
        // Téléchargement volontaire : rétablir l'ancienne TVA 18 % et les anciennes valeurs
        // serait contre les exigences AUDCIF et CGI en vigueur.
    }
};
