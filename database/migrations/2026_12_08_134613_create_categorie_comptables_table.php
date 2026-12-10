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
        Schema::create('categorie_comptables', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('code', 20)->unique();
            $table->string('libelle', 150);
            $table->string('nature', 30)->nullable(); // actif, passif, charge, produit, tresorerie, special, analytique...
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['code' => 'CL1', 'libelle' => 'Comptes de capitaux', 'nature' => 'passif'],
            ['code' => 'CL2', 'libelle' => 'Comptes d’immobilisations', 'nature' => 'actif'],
            ['code' => 'CL3', 'libelle' => 'Comptes de stocks', 'nature' => 'actif'],
            ['code' => 'CL4', 'libelle' => 'Comptes de tiers', 'nature' => 'mixte'],
            ['code' => 'CL5', 'libelle' => 'Comptes de trésorerie', 'nature' => 'tresorerie'],
            ['code' => 'CL6', 'libelle' => 'Comptes de charges', 'nature' => 'charge'],
            ['code' => 'CL7', 'libelle' => 'Comptes de produits', 'nature' => 'produit'],
            ['code' => 'CL8', 'libelle' => 'Comptes spéciaux', 'nature' => 'special'],
            ['code' => 'CL9', 'libelle' => 'Comptabilité analytique', 'nature' => 'analytique'],
        ];

        foreach ($defaults as $row) {
            DB::table('categorie_comptables')->insert([
                'uuid' => (string) Str::uuid(),
                'code' => $row['code'],
                'libelle' => $row['libelle'],
                'nature' => $row['nature'],
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categorie_comptables');
    }
};
