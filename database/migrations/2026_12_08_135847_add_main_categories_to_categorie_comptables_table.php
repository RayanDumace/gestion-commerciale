<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        $now = now();
        $rows = [
            ['code' => 'ACH', 'libelle' => "Comptes d'achats", 'nature' => 'charge'],
            ['code' => 'VTE', 'libelle' => 'Comptes de ventes', 'nature' => 'produit'],
            ['code' => 'CLT', 'libelle' => 'Comptes clients', 'nature' => 'actif'],
            ['code' => 'FRS', 'libelle' => 'Comptes fournisseurs', 'nature' => 'passif'],
            ['code' => 'TVA', 'libelle' => 'TVA et taxes', 'nature' => 'mixte'],
            ['code' => 'CAI', 'libelle' => 'Caisse', 'nature' => 'tresorerie'],
            ['code' => 'BQE', 'libelle' => 'Banque', 'nature' => 'tresorerie'],
            ['code' => 'PER', 'libelle' => 'Personnel et salaires', 'nature' => 'mixte'],
            ['code' => 'IMP', 'libelle' => 'Impôts et taxes', 'nature' => 'charge'],
            ['code' => 'AMO', 'libelle' => 'Amortissements et provisions', 'nature' => 'charge'],
        ];

        foreach ($rows as $row) {
            $exists = DB::table('categorie_comptables')->where('code', $row['code'])->exists();
            if ($exists) {
                continue;
            }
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
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        DB::table('categorie_comptables')
            ->whereIn('code', ['ACH', 'VTE', 'CLT', 'FRS', 'TVA', 'CAI', 'BQE', 'PER', 'IMP', 'AMO'])
            ->where('is_system', true)
            ->delete();
    }
};
