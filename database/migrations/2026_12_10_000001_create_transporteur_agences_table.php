<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transporteurs') || ! Schema::hasTable('agences')) {
            return;
        }

        if (! Schema::hasTable('transporteur_agences')) {
            Schema::create('transporteur_agences', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('transporteur_id');
                $table->uuid('transporteur_uuid')->nullable();
                $table->unsignedBigInteger('agence_id');
                $table->uuid('agence_uuid')->nullable();
                $table->timestamps();

                $table->unique(['transporteur_uuid', 'agence_uuid']);
                $table->index(['agence_uuid', 'transporteur_uuid']);
                $table->index('transporteur_id');
            });
        }

        $this->backfillDepuisAgenceUnique();
    }

    public function down(): void
    {
        Schema::dropIfExists('transporteur_agences');
    }

    /**
     * Reprend l'agence unique historique de chaque transporteur dans le pivot.
     */
    private function backfillDepuisAgenceUnique(): void
    {
        if (! Schema::hasColumn('transporteurs', 'agence_id')
            && ! Schema::hasColumn('transporteurs', 'agence_uuid')) {
            return;
        }

        $colonnes = ['id'];
        foreach (['agence_id', 'agence_uuid', 'uuid', 'nom'] as $colonne) {
            if (Schema::hasColumn('transporteurs', $colonne)) {
                $colonnes[] = $colonne;
            }
        }

        $transporteurs = DB::table('transporteurs')
            ->where(function ($query): void {
                if (Schema::hasColumn('transporteurs', 'agence_id')) {
                    $query->whereNotNull('agence_id');
                }
                if (Schema::hasColumn('transporteurs', 'agence_uuid')) {
                    $query->orWhereNotNull('agence_uuid');
                }
            })
            ->get($colonnes);

        $now = now();

        foreach ($transporteurs as $transporteur) {
            $agenceId = $transporteur->agence_id ?? null;
            $agenceUuid = $transporteur->agence_uuid ?? null;

            if (! $agenceUuid && $agenceId && Schema::hasColumn('agences', 'uuid')) {
                $agenceUuid = DB::table('agences')->where('id', $agenceId)->value('uuid');
            }

            if (! $agenceId && $agenceUuid) {
                $agenceId = DB::table('agences')->where('uuid', $agenceUuid)->value('id');
            }

            if (! $agenceId && ! $agenceUuid) {
                continue;
            }

            $existe = DB::table('transporteur_agences')
                ->where('transporteur_id', $transporteur->id)
                ->when($agenceUuid, fn ($query) => $query->where('agence_uuid', $agenceUuid))
                ->when(! $agenceUuid, fn ($query) => $query->where('agence_id', $agenceId))
                ->exists();

            if ($existe) {
                continue;
            }

            DB::table('transporteur_agences')->insert([
                'transporteur_id' => $transporteur->id,
                'transporteur_uuid' => $transporteur->uuid ?? null,
                'agence_id' => $agenceId,
                'agence_uuid' => $agenceUuid,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
