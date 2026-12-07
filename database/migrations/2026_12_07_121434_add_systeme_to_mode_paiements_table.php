<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mode_paiements', function (Blueprint $table): void {
            $table->boolean('systeme')->default(false)->after('actif');
        });

        $systemes = ['CREDIT', 'ESPECE', 'CARTE BANCAIRE'];

        foreach ($systemes as $libelle) {
            $exists = DB::table('mode_paiements')->whereRaw('UPPER(libelle) = ?', [$libelle])->exists();

            if ($exists) {
                DB::table('mode_paiements')
                    ->whereRaw('UPPER(libelle) = ?', [$libelle])
                    ->update(['systeme' => true, 'actif' => true]);
            } else {
                DB::table('mode_paiements')->insert([
                    'libelle' => $libelle,
                    'description' => 'Mode de règlement système',
                    'delai_echeance' => $libelle === 'CREDIT' ? 30 : 0,
                    'actif' => true,
                    'systeme' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('mode_paiements', function (Blueprint $table): void {
            $table->dropColumn('systeme');
        });
    }
};
