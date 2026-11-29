<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('caissier_caisse')) {
            Schema::create('caissier_caisse', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('caissier_id');
                $table->unsignedBigInteger('caisse_id');
                $table->boolean('is_principale')->default(false);
                $table->timestamps();

                $table->unique(['caissier_id', 'caisse_id']);
                $table->index(['caisse_id', 'caissier_id']);
                $table->index('caissier_id');
            });
        }

        // Migrer les affectations historiques caisse -> caissier.
        $affectations = DB::table('caisses')
            ->whereNotNull('caissier_id')
            ->select('id', 'caissier_id')
            ->get();

        $now = now();
        foreach ($affectations as $affectation) {
            $exists = DB::table('caissier_caisse')
                ->where('caissier_id', $affectation->caissier_id)
                ->where('caisse_id', $affectation->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $aDejaPrincipale = DB::table('caissier_caisse')
                ->where('caissier_id', $affectation->caissier_id)
                ->where('is_principale', true)
                ->exists();

            DB::table('caissier_caisse')->insert([
                'caissier_id' => $affectation->caissier_id,
                'caisse_id' => $affectation->id,
                'is_principale' => ! $aDejaPrincipale,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restauration best-effort de l'ancien champ caissier_id.
        if (Schema::hasTable('caissier_caisse') && Schema::hasColumn('caisses', 'caissier_id')) {
            $affectations = DB::table('caissier_caisse')
                ->orderByDesc('is_principale')
                ->orderBy('id')
                ->get();

            foreach ($affectations as $affectation) {
                DB::table('caisses')
                    ->where('id', $affectation->caisse_id)
                    ->whereNull('caissier_id')
                    ->update(['caissier_id' => $affectation->caissier_id]);
            }
        }

        Schema::dropIfExists('caissier_caisse');
    }
};
