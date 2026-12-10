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
        Schema::create('journal_comptables', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('code', 20)->unique();
            $table->string('libelle', 150);
            $table->string('type', 30)->default('general'); // achats, ventes, banque, caisse, operations_diverses, paie, a_nouveaux, general
            $table->string('compte_contrepartie', 30)->nullable();
            $table->string('prefixe_piece', 20)->nullable();
            $table->unsignedInteger('prochain_numero')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['code' => 'ACH', 'libelle' => 'Journal des achats', 'type' => 'achats', 'compte_contrepartie' => null, 'prefixe_piece' => 'ACH', 'description' => 'Achats fournisseurs et charges liées.'],
            ['code' => 'VTE', 'libelle' => 'Journal des ventes', 'type' => 'ventes', 'compte_contrepartie' => null, 'prefixe_piece' => 'VTE', 'description' => 'Ventes clients et produits.'],
            ['code' => 'BQ', 'libelle' => 'Journal de banque', 'type' => 'banque', 'compte_contrepartie' => null, 'prefixe_piece' => 'BQ', 'description' => 'Encaissements et décaissements bancaires.'],
            ['code' => 'CAI', 'libelle' => 'Journal de caisse', 'type' => 'caisse', 'compte_contrepartie' => null, 'prefixe_piece' => 'CAI', 'description' => 'Mouvements de caisse.'],
            ['code' => 'OD', 'libelle' => 'Journal des opérations diverses', 'type' => 'operations_diverses', 'compte_contrepartie' => null, 'prefixe_piece' => 'OD', 'description' => 'Écritures diverses et régularisations.'],
            ['code' => 'AN', 'libelle' => 'Journal des à-nouveaux', 'type' => 'a_nouveaux', 'compte_contrepartie' => null, 'prefixe_piece' => 'AN', 'description' => "Reprise des soldes à l'ouverture."],
            ['code' => 'PAI', 'libelle' => 'Journal de paie', 'type' => 'paie', 'compte_contrepartie' => null, 'prefixe_piece' => 'PAI', 'description' => 'Salaires et charges sociales.'],
        ];

        foreach ($rows as $row) {
            DB::table('journal_comptables')->insert([
                'uuid' => (string) Str::uuid(),
                'code' => $row['code'],
                'libelle' => $row['libelle'],
                'type' => $row['type'],
                'compte_contrepartie' => $row['compte_contrepartie'],
                'prefixe_piece' => $row['prefixe_piece'],
                'prochain_numero' => 1,
                'description' => $row['description'],
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_comptables');
    }
};
