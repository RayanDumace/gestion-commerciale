<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * @return array<string, array{libelle: string, nature: string, base: string}>
     */
    private function systemCategories(): array
    {
        return [
            'CL1' => ['libelle' => 'Comptes de capitaux', 'nature' => 'passif', 'base' => '10'],
            'CL2' => ['libelle' => "Comptes d'immobilisations", 'nature' => 'actif', 'base' => '21'],
            'CL3' => ['libelle' => 'Comptes de stocks', 'nature' => 'actif', 'base' => '31'],
            'CL4' => ['libelle' => 'Comptes de tiers', 'nature' => 'mixte', 'base' => '40'],
            'CL5' => ['libelle' => 'Comptes de trésorerie', 'nature' => 'tresorerie', 'base' => '52'],
            'CL6' => ['libelle' => 'Comptes de charges', 'nature' => 'charge', 'base' => '60'],
            'CL7' => ['libelle' => 'Comptes de produits', 'nature' => 'produit', 'base' => '70'],
            'CL8' => ['libelle' => 'Comptes spéciaux', 'nature' => 'special', 'base' => '81'],
            'CL9' => ['libelle' => 'Comptabilité analytique', 'nature' => 'analytique', 'base' => '90'],
            'ACH' => ['libelle' => "Comptes d'achats", 'nature' => 'charge', 'base' => '60'],
            'VTE' => ['libelle' => 'Comptes de ventes', 'nature' => 'produit', 'base' => '70'],
            'CLT' => ['libelle' => 'Comptes clients', 'nature' => 'actif', 'base' => '411'],
            'FRS' => ['libelle' => 'Comptes fournisseurs', 'nature' => 'passif', 'base' => '401'],
            'TVA' => ['libelle' => 'TVA et taxes', 'nature' => 'mixte', 'base' => '4457'],
            'CAI' => ['libelle' => 'Caisse', 'nature' => 'tresorerie', 'base' => '571'],
            'BQE' => ['libelle' => 'Banque', 'nature' => 'tresorerie', 'base' => '521'],
            'PER' => ['libelle' => 'Personnel et salaires', 'nature' => 'mixte', 'base' => '42'],
            'IMP' => ['libelle' => 'Impôts et taxes', 'nature' => 'charge', 'base' => '64'],
            'AMO' => ['libelle' => 'Amortissements et provisions', 'nature' => 'charge', 'base' => '28'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function assignmentRules(): array
    {
        return [
            '60' => 'ACH',
            '70' => 'VTE',
            '41' => 'CLT',
            '40' => 'FRS',
            '44' => 'TVA',
            '57' => 'CAI',
            '52' => 'BQE',
            '42' => 'PER',
            '64' => 'IMP',
            '28' => 'AMO',
            '1' => 'CL1',
            '2' => 'CL2',
            '3' => 'CL3',
            '4' => 'CL4',
            '5' => 'CL5',
            '6' => 'CL6',
            '7' => 'CL7',
            '8' => 'CL8',
            '9' => 'CL9',
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        if (! Schema::hasColumn('categorie_comptables', 'compte_base_numero')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->string('compte_base_numero', 20)->nullable()->after('nature');
            });
        }

        $now = now();
        $uuidParCode = [];

        foreach ($this->systemCategories() as $code => $row) {
            $existing = DB::table('categorie_comptables')->where('code', $code)->first();

            if ($existing) {
                DB::table('categorie_comptables')->where('id', $existing->id)->update([
                    'compte_base_numero' => $existing->compte_base_numero ?: $row['base'],
                    'updated_at' => $now,
                ]);
                $uuidParCode[$code] = $existing->uuid;

                continue;
            }

            $uuid = (string) Str::uuid();
            DB::table('categorie_comptables')->insert([
                'uuid' => $uuid,
                'code' => $code,
                'libelle' => $row['libelle'],
                'nature' => $row['nature'],
                'compte_base_numero' => $row['base'],
                'is_system' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $uuidParCode[$code] = $uuid;
        }

        if (! Schema::hasColumn('comptes_standards', 'categorie_comptable_uuid')) {
            return;
        }

        $comptes = DB::table('comptes_standards')
            ->whereNull('categorie_comptable_uuid')
            ->get(['id', 'numero']);

        $groupes = [];
        foreach ($comptes as $compte) {
            $numero = (string) $compte->numero;
            $codeTrouve = null;
            foreach ($this->assignmentRules() as $prefixe => $code) {
                if (str_starts_with($numero, (string) $prefixe)) {
                    $codeTrouve = $code;
                    break;
                }
            }

            $uuid = $codeTrouve ? ($uuidParCode[$codeTrouve] ?? null) : null;
            if (! $uuid) {
                continue;
            }

            $groupes[$uuid][] = $compte->id;
        }

        foreach ($groupes as $uuid => $ids) {
            foreach (array_chunk($ids, 500) as $chunk) {
                DB::table('comptes_standards')->whereIn('id', $chunk)->update([
                    'categorie_comptable_uuid' => $uuid,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        if (Schema::hasColumn('categorie_comptables', 'compte_base_numero')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->dropColumn('compte_base_numero');
            });
        }
    }
};
